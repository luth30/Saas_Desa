<?php

namespace App\Services;

use App\Contracts\Services\ReportServiceInterface;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\MapMarker;
use App\Models\Report;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\NewReportNotification;
use App\Notifications\ReportStatusChangedNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Citizen report (Pelaporan Warga) domain service.
 *
 * Implements the report state machine and orchestrates the multi-step
 * creation flow (record + photos + map marker + admin notification)
 * inside a single database transaction. On any failure the transaction
 * is rolled back and any photo files already written to storage are
 * removed.
 */
class ReportService implements ReportServiceInterface
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_REJECTED = 'rejected';

    /**
     * Allowed status transitions for the report state machine.
     *
     * Map of `current_status => list of allowed next statuses`. Per
     * Requirement 7.1 the only valid transitions are:
     *   pending      -> in_progress, rejected
     *   in_progress  -> resolved, rejected
     *   rejected     -> pending      (allow reopening)
     *   resolved     -> (terminal)
     *
     * @var array<string, array<int, string>>
     */
    public const VALID_TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_IN_PROGRESS, self::STATUS_REJECTED],
        self::STATUS_IN_PROGRESS => [self::STATUS_RESOLVED, self::STATUS_REJECTED],
        self::STATUS_REJECTED => [self::STATUS_PENDING],
        self::STATUS_RESOLVED => [],
    ];

    /**
     * Storage disk used for tenant-scoped uploads. The `local` disk
     * (storage/app/private) keeps files outside the web root so they
     * can later be served via signed URLs (see task 7.4).
     */
    private const STORAGE_DISK = 'local';

    public function create(Tenant $tenant, User $reporter, array $data): Report
    {
        /** @var array<int, string> $uploadedPaths */
        $uploadedPaths = [];

        try {
            return DB::transaction(function () use ($tenant, $reporter, $data, &$uploadedPaths) {
                // Step 1 — create the report record with status "pending".
                $report = Report::create([
                    'tenant_id' => $tenant->id,
                    'reporter_id' => $reporter->id,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'category' => $data['category'],
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'address' => $data['address'] ?? null,
                    'status' => self::STATUS_PENDING,
                ]);

                // Step 2 — store any photo attachments under the
                // tenant- and report-scoped path.
                $photos = $data['photos'] ?? [];
                if (! empty($photos)) {
                    foreach ($photos as $photo) {
                        if (! $photo instanceof UploadedFile) {
                            continue;
                        }

                        $path = $this->storePhoto($tenant, $report, $photo);
                        $uploadedPaths[] = $path;

                        $report->photos()->create([
                            'path' => $path,
                            'filename' => $photo->getClientOriginalName(),
                            'size' => $photo->getSize(),
                        ]);
                    }
                }

                // Step 3 — create a "laporan" map marker when coordinates
                // are provided so the report shows up on the public map.
                if ($report->latitude !== null && $report->longitude !== null) {
                    MapMarker::create([
                        'tenant_id' => $tenant->id,
                        'name' => $report->title,
                        'description' => $report->description,
                        'category' => 'laporan',
                        'latitude' => $report->latitude,
                        'longitude' => $report->longitude,
                        'metadata' => [
                            'report_id' => $report->id,
                            'status' => $report->status,
                        ],
                        'is_active' => true,
                    ]);
                }

                // Step 4 — notify admin_desa users of the new report.
                $this->notifyAdminsOfNewReport($tenant, $report, $reporter);

                return $report->load('photos');
            });
        } catch (Throwable $e) {
            // Transaction was rolled back. Clean up any photo files we
            // wrote before the failure so the storage doesn't accumulate
            // orphaned uploads (Requirement 6.6).
            $this->cleanupUploadedPhotos($uploadedPaths);
            throw $e;
        }
    }

    public function updateStatus(Report $report, string $status, ?string $note = null): void
    {
        $allowed = self::VALID_TRANSITIONS[$report->status] ?? [];

        if (! in_array($status, $allowed, true)) {
            throw InvalidStatusTransitionException::forTransition($report->status, $status);
        }

        $report->status = $status;

        if ($note !== null) {
            $report->admin_note = $note;
        }

        if ($status === self::STATUS_RESOLVED) {
            $report->resolved_at = now();
        }

        $report->save();

        // Notify the reporter about the status change.
        $this->notifyReporterOfStatusChange($report, $status);

        $this->logStatusChange($report, $status, $note);
    }

    public function getByTenant(Tenant $tenant, ?string $status = null): LengthAwarePaginator
    {
        $query = Report::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('created_at');

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query->paginate(20);
    }

    /**
     * @return Collection<int, Report>
     */
    public function getByReporter(User $reporter): Collection
    {
        return Report::withoutTenantScope()
            ->where('reporter_id', $reporter->id)
            ->orderByDesc('created_at')
            ->get();
    }

    public function getStatistics(Tenant $tenant): array
    {
        $byStatus = Report::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->all();

        return [
            'total' => array_sum($byStatus),
            'pending' => (int) ($byStatus[self::STATUS_PENDING] ?? 0),
            'in_progress' => (int) ($byStatus[self::STATUS_IN_PROGRESS] ?? 0),
            'resolved' => (int) ($byStatus[self::STATUS_RESOLVED] ?? 0),
            'rejected' => (int) ($byStatus[self::STATUS_REJECTED] ?? 0),
        ];
    }

    public function attachPhoto(Report $report, UploadedFile $file): void
    {
        $tenant = $report->tenant;

        if (! $tenant instanceof Tenant) {
            throw new \RuntimeException(
                'Report is not associated with a tenant; cannot store photo.'
            );
        }

        $path = $this->storePhoto($tenant, $report, $file);

        $report->photos()->create([
            'path' => $path,
            'filename' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
        ]);
    }

    /**
     * Store a single photo under `tenants/{tenant_id}/reports/{report_id}/`
     * on the configured disk and return the resulting storage path.
     */
    private function storePhoto(Tenant $tenant, Report $report, UploadedFile $photo): string
    {
        $directory = sprintf('tenants/%d/reports/%d', $tenant->id, $report->id);

        return $photo->store($directory, self::STORAGE_DISK);
    }

    /**
     * Best-effort removal of orphaned uploads after a failed transaction.
     */
    private function cleanupUploadedPhotos(array $paths): void
    {
        foreach ($paths as $path) {
            try {
                Storage::disk(self::STORAGE_DISK)->delete($path);
            } catch (Throwable $e) {
                // Swallow cleanup errors so we don't mask the original
                // exception that caused the rollback.
            }
        }
    }

    /**
     * Notify all admin_desa users of the tenant about the new report
     * and record a SystemLog entry for audit purposes.
     */
    private function notifyAdminsOfNewReport(Tenant $tenant, Report $report, User $reporter): void
    {
        // Send notification to all admin_desa users of this tenant.
        $admins = User::where('tenant_id', $tenant->id)
            ->where('role', 'admin_desa')
            ->where('is_active', true)
            ->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new NewReportNotification($report, $reporter));
        }

        // Also record a system log entry for audit trail.
        SystemLogger::record(
            level: 'info',
            action: 'report.created',
            message: sprintf(
                "Laporan baru: %s (kategori: %s) oleh %s",
                $report->title,
                $report->category,
                $reporter->name,
            ),
            context: [
                'report_id' => $report->id,
                'category' => $report->category,
                'reporter_id' => $reporter->id,
                'reporter_name' => $reporter->name,
            ],
            tenantId: $tenant->id,
            userId: $reporter->id,
        );
    }

    /**
     * Notify the reporter that their report's status has changed.
     */
    private function notifyReporterOfStatusChange(Report $report, string $newStatus): void
    {
        $reporter = $report->reporter;

        if ($reporter instanceof User) {
            $reporter->notify(new ReportStatusChangedNotification($report, $newStatus));
        }
    }

    private function logStatusChange(Report $report, string $status, ?string $note): void
    {
        SystemLogger::record(
            level: 'info',
            action: 'report.status_changed',
            message: sprintf(
                "Status laporan #%d berubah menjadi '%s'",
                $report->id,
                $status,
            ),
            context: [
                'report_id' => $report->id,
                'status' => $status,
                'admin_note' => $note,
                'reporter_id' => $report->reporter_id,
            ],
            tenantId: $report->tenant_id,
        );
    }
}
