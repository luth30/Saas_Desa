<?php

namespace App\Livewire\SuperAdmin;

use App\Contracts\Services\BackupServiceInterface;
use App\Models\Backup;
use App\Models\BlockedIp;
use App\Models\SystemLog;
use App\Services\SystemLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Super Admin → Backup & Keamanan page (Requirements 23.1, 23.2, 23.4,
 * 23.5, 23.6).
 *
 * Surfaces two columns of operational tooling for the platform operator:
 *
 *   1. Backup
 *      - History list of every backup record (timestamp, type, size,
 *        status) ordered by most recent first.
 *      - "Backup Sekarang" button that delegates to BackupService::
 *        createBackup('manual', auth()->id()) which persists a `queued`
 *        record and dispatches BackupDatabaseJob. The view renders a
 *        wire:poll-driven progress indicator while a backup row is in
 *        the queued/running state (Requirement 23.2).
 *      - Restore action behind a confirmation dialog that requires the
 *        operator to type the platform name (`config('app.name')`)
 *        before the restore proceeds (Requirement 23.4). Restore itself
 *        runs synchronously through BackupService::restore.
 *
 *   2. Security
 *      - Failed login attempts in the last 24 hours grouped by
 *        ip_address with attempt count and last_seen timestamp
 *        (Requirement 23.5).
 *      - "Block IP" form (ip + optional reason) that creates a
 *        BlockedIp record. The BlockBlacklistedIp middleware
 *        (Requirement 23.6) starts rejecting matching requests with
 *        HTTP 403 within ~60s (its cache TTL).
 *      - Active sessions counter — a count of session rows currently
 *        attributed to a user_id when the session driver is
 *        `database`. For non-database drivers the count is reported as
 *        null and the view falls back to a "Tidak tersedia" label.
 */
#[Layout('layouts.super-admin', [
    'title' => 'Backup & Keamanan',
    'breadcrumb' => 'Backup & Keamanan',
    'subtitle' => 'Kelola backup database dan respons insiden keamanan',
    'breadcrumbIcon' => 'security',
])]
class BackupSecurity extends Component
{
    /**
     * Window (hours) used when grouping failed login attempts. Mirrors
     * the requirement language ("dalam 24 jam terakhir") so any future
     * change to the spec lands here.
     */
    public const FAILED_LOGIN_WINDOW_HOURS = 24;

    /**
     * SystemLog action name used by every login controller when a login
     * attempt fails. Defined as a constant so the test suite and the UI
     * grouping query agree on the exact value.
     */
    public const FAILED_LOGIN_ACTION = 'auth.login.failed';

    /**
     * Restore confirmation — id of the backup the operator clicked
     * "Restore" on. While non-null the restore modal is rendered and
     * the operator is asked to type the platform name.
     */
    public ?int $restoreId = null;

    /**
     * Free-text input bound to the restore modal. Must match
     * config('app.name') exactly before {@see self::restore()} commits.
     */
    public string $confirmText = '';

    /**
     * IP address bound to the "Block IP" form.
     */
    public string $blockIpAddress = '';

    /**
     * Optional human-readable reason captured alongside the block.
     */
    public string $blockReason = '';

    /**
     * Trigger a manual backup. Delegates to BackupService::createBackup
     * which inserts a `queued` row and dispatches BackupDatabaseJob.
     * The job updates status → running → completed/failed; the view's
     * wire:poll picks up the progress as it happens (Requirement 23.2).
     */
    public function createBackup(): void
    {
        $backup = app(BackupServiceInterface::class)
            ->createBackup('manual', auth()->id());

        SystemLogger::record(
            level: 'info',
            action: 'backup.created',
            message: "Super admin memicu backup manual #{$backup->id}.",
            context: [
                'backup_id' => $backup->id,
                'type' => $backup->type,
            ],
            userId: auth()->id(),
        );

        session()->flash(
            'backup-flash',
            "Backup #{$backup->id} sedang diproses. Status akan diperbarui otomatis."
        );
    }

    /**
     * Open the restore confirmation modal for the given backup.
     */
    public function startRestore(int $backupId): void
    {
        $this->restoreId = $backupId;
        $this->confirmText = '';
        $this->resetErrorBag('confirmText');
    }

    /**
     * Cancel an in-progress restore confirmation.
     */
    public function cancelRestore(): void
    {
        $this->restoreId = null;
        $this->confirmText = '';
        $this->resetErrorBag('confirmText');
    }

    /**
     * Commit a database restore. Per Requirement 23.4 the operator must
     * type the platform name (`config('app.name')`) into the modal —
     * any other value (including a near miss) aborts the operation
     * with a validation error.
     */
    public function restore(): void
    {
        if ($this->restoreId === null) {
            return;
        }

        $platformName = (string) config('app.name', 'DesaEtam');

        if ($this->confirmText !== $platformName) {
            $this->addError(
                'confirmText',
                "Ketik \"{$platformName}\" persis untuk mengonfirmasi pemulihan."
            );

            return;
        }

        $backup = Backup::findOrFail($this->restoreId);

        try {
            app(BackupServiceInterface::class)->restore($backup);

            SystemLogger::record(
                level: 'warning',
                action: 'backup.restored',
                message: "Super admin memulihkan backup #{$backup->id}.",
                context: [
                    'backup_id' => $backup->id,
                    'path' => $backup->path,
                ],
                userId: auth()->id(),
            );

            session()->flash(
                'backup-flash',
                "Backup #{$backup->id} berhasil dipulihkan."
            );
        } catch (\Throwable $e) {
            SystemLogger::record(
                level: 'error',
                action: 'backup.restore.failed',
                message: "Pemulihan backup #{$backup->id} gagal: {$e->getMessage()}",
                context: [
                    'backup_id' => $backup->id,
                ],
                userId: auth()->id(),
            );

            session()->flash(
                'backup-error',
                "Pemulihan backup gagal: {$e->getMessage()}"
            );
        }

        $this->restoreId = null;
        $this->confirmText = '';
    }

    /**
     * Block the IP currently in the form. Validates the IP is well
     * formed and not already blocked, then writes a BlockedIp row.
     * BlockBlacklistedIp will start rejecting matching traffic on its
     * next cache miss (~60 seconds — see middleware constant).
     */
    public function blockIp(): void
    {
        $data = $this->validate([
            'blockIpAddress' => ['required', 'ip', 'max:45'],
            'blockReason' => ['nullable', 'string', 'max:255'],
        ], [
            'blockIpAddress.required' => 'Alamat IP wajib diisi.',
            'blockIpAddress.ip' => 'Alamat IP tidak valid.',
        ], [
            'blockIpAddress' => 'alamat IP',
            'blockReason' => 'alasan',
        ]);

        $ip = $data['blockIpAddress'];

        $existing = BlockedIp::where('ip_address', $ip)->first();
        if ($existing !== null) {
            // Idempotent: if the row exists, refresh the reason and
            // ensure it's permanent (no expiry). This keeps the form
            // usable for promoting an expiring block to permanent.
            $existing->forceFill([
                'reason' => $data['blockReason'] ?? $existing->reason,
                'blocked_by' => auth()->id(),
                'expires_at' => null,
            ])->save();
        } else {
            BlockedIp::create([
                'ip_address' => $ip,
                'reason' => $data['blockReason'] ?? null,
                'blocked_by' => auth()->id(),
                'expires_at' => null,
            ]);
        }

        // Invalidate the BlockBlacklistedIp cache for this IP so the
        // block takes effect on the very next request, not after the
        // 60s cache TTL.
        Cache::forget('security:blocked-ip:' . $ip);

        SystemLogger::record(
            level: 'warning',
            action: 'security.ip.blocked',
            message: "Super admin memblokir IP {$ip}.",
            context: [
                'ip' => $ip,
                'reason' => $data['blockReason'] ?? null,
            ],
            userId: auth()->id(),
            ipAddress: $ip,
        );

        $this->blockIpAddress = '';
        $this->blockReason = '';

        session()->flash('security-flash', "IP {$ip} berhasil diblokir.");
    }

    /**
     * Remove a previously-blocked IP. Re-warms nothing: the next
     * request from that IP will bypass the middleware as expected.
     */
    public function unblockIp(int $id): void
    {
        $blocked = BlockedIp::find($id);
        if ($blocked === null) {
            return;
        }

        $ip = $blocked->ip_address;
        $blocked->delete();

        Cache::forget('security:blocked-ip:' . $ip);

        SystemLogger::record(
            level: 'info',
            action: 'security.ip.unblocked',
            message: "Super admin mencabut blokir IP {$ip}.",
            context: ['ip' => $ip],
            userId: auth()->id(),
            ipAddress: $ip,
        );

        session()->flash('security-flash', "IP {$ip} berhasil dibuka blokirnya.");
    }

    public function render(): View
    {
        return view('livewire.super-admin.backup-security', [
            'backups' => app(BackupServiceInterface::class)->listBackups(),
            'failedLogins' => $this->failedLoginsByIp(),
            'blockedIps' => BlockedIp::with('blockedBy')
                ->orderByDesc('created_at')
                ->limit(50)
                ->get(),
            'activeSessions' => $this->activeSessionsCount(),
            'platformName' => (string) config('app.name', 'DesaEtam'),
        ]);
    }

    /**
     * Aggregate failed login attempts in the last 24 hours grouped by
     * source IP. Returns rows of the shape:
     *
     *   {
     *     ip_address:   string,
     *     attempts:     int,
     *     last_seen:    Carbon,
     *     last_email:   ?string,   // best-effort from context payload
     *     is_blocked:   bool,      // true when an active BlockedIp exists
     *   }
     *
     * Sorted by attempts desc, then last_seen desc, so the most
     * suspicious sources surface first.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function failedLoginsByIp(): \Illuminate\Support\Collection
    {
        $since = Carbon::now()->subHours(self::FAILED_LOGIN_WINDOW_HOURS);

        $rows = SystemLog::query()
            ->where('action', self::FAILED_LOGIN_ACTION)
            ->where('created_at', '>=', $since)
            ->whereNotNull('ip_address')
            ->select('ip_address', DB::raw('COUNT(*) as attempts'), DB::raw('MAX(created_at) as last_seen'))
            ->groupBy('ip_address')
            ->orderByDesc('attempts')
            ->orderByDesc(DB::raw('MAX(created_at)'))
            ->limit(50)
            ->get();

        // Set of currently-blocked IPs, used to badge each row so the
        // operator can tell at a glance which IPs already have action
        // taken against them.
        $blockedSet = BlockedIp::active()
            ->whereIn('ip_address', $rows->pluck('ip_address')->all())
            ->pluck('ip_address')
            ->all();

        return $rows->map(function ($row) use ($blockedSet): object {
            return (object) [
                'ip_address' => $row->ip_address,
                'attempts' => (int) $row->attempts,
                'last_seen' => Carbon::parse($row->last_seen),
                'is_blocked' => in_array($row->ip_address, $blockedSet, true),
            ];
        });
    }

    /**
     * Count of currently-active user sessions. Only meaningful when
     * the application uses the database session driver — for any other
     * driver we return null and the view shows a fallback.
     */
    private function activeSessionsCount(): ?int
    {
        if (config('session.driver') !== 'database') {
            return null;
        }

        $table = (string) config('session.table', 'sessions');

        try {
            return (int) DB::table($table)
                ->whereNotNull('user_id')
                ->count();
        } catch (\Throwable) {
            // Sessions table may not exist (fresh install / test env
            // without the optional sessions migration). Treat as
            // unknown rather than crashing the page.
            return null;
        }
    }
}
