<?php

namespace App\Services;

use App\Contracts\Services\SystemLogServiceInterface;
use App\Models\SystemLog;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SystemLogService implements SystemLogServiceInterface
{
    /**
     * Default page size for log queries (Requirement 26.9).
     */
    public const DEFAULT_PER_PAGE = 20;

    /**
     * Hard ceiling on per-page size (Requirement 26.10).
     */
    public const MAX_PER_PAGE = 100;

    /**
     * CSV header columns. Kept in one place so {@see export()} and any
     * downstream consumer agree on the layout.
     *
     * @var array<int, string>
     */
    public const EXPORT_HEADERS = [
        'id',
        'level',
        'tenant_id',
        'user_id',
        'action',
        'message',
        'ip_address',
        'created_at',
    ];

    /**
     * {@inheritDoc}
     *
     * Delegates to the existing SystemLogger so failed logins / blocked IP
     * paths and the new admin surface share a single persistence path.
     */
    public function record(
        string $level,
        string $action,
        string $message,
        array $context = [],
        ?int $tenantId = null,
        ?int $userId = null,
        ?string $ipAddress = null,
    ): SystemLog {
        return SystemLogger::record(
            level: $level,
            action: $action,
            message: $message,
            context: $context,
            tenantId: $tenantId,
            userId: $userId,
            ipAddress: $ipAddress,
        );
    }

    /**
     * {@inheritDoc}
     *
     * Filters are applied conditionally so an empty filter set returns the
     * full log ordered by newest entries first (Requirement 22.1).
     */
    public function query(array $filters = []): LengthAwarePaginator
    {
        $perPage = $this->resolvePerPage($filters['per_page'] ?? null);

        return $this->buildQuery($filters)->paginate($perPage);
    }

    /**
     * {@inheritDoc}
     *
     * Streams the result set in chunks so exports of large date ranges do
     * not exhaust memory. Suitable for direct download by Super Admin.
     */
    public function export(array $filters = []): StreamedResponse
    {
        $query = $this->buildQuery($filters);

        $filename = sprintf(
            'system-logs-%s.csv',
            Carbon::now()->format('Ymd-His')
        );

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ];

        $callback = function () use ($query): void {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so spreadsheet apps (Excel) recognise the encoding.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, self::EXPORT_HEADERS);

            $query->chunk(500, function ($logs) use ($handle): void {
                /** @var SystemLog $log */
                foreach ($logs as $log) {
                    fputcsv($handle, [
                        $log->id,
                        $log->level,
                        $log->tenant_id,
                        $log->user_id,
                        $log->action,
                        $log->message,
                        $log->ip_address,
                        optional($log->created_at)->toIso8601String(),
                    ]);
                }
            });

            fclose($handle);
        };

        return new StreamedResponse($callback, 200, $headers);
    }

    /**
     * {@inheritDoc}
     */
    public function purgeOlderThan(int $days): int
    {
        if ($days < 0) {
            throw new \InvalidArgumentException('Days must be non-negative.');
        }

        $cutoff = Carbon::now()->subDays($days);

        return SystemLog::query()
            ->where('created_at', '<', $cutoff)
            ->delete();
    }

    /**
     * Compose the base query with all supported filters applied.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<SystemLog>
     */
    private function buildQuery(array $filters): Builder
    {
        $query = SystemLog::query()->orderByDesc('created_at');

        if (! empty($filters['level'])) {
            $query->where('level', $filters['level']);
        }

        if (! empty($filters['tenant_id'])) {
            $query->where('tenant_id', (int) $filters['tenant_id']);
        }

        if (! empty($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }

        if (! empty($filters['from'])) {
            $query->where('created_at', '>=', $this->parseDate($filters['from']));
        }

        if (! empty($filters['to'])) {
            $query->where('created_at', '<=', $this->parseDate($filters['to']));
        }

        if (! empty($filters['search'])) {
            $term = '%' . $filters['search'] . '%';
            $query->where(function (Builder $sub) use ($term): void {
                $sub->where('message', 'like', $term)
                    ->orWhere('action', 'like', $term);
            });
        }

        return $query;
    }

    /**
     * Coerce arbitrary date inputs (string, DateTimeInterface, Carbon) into
     * a Carbon instance for query binding.
     */
    private function parseDate(mixed $value): CarbonInterface
    {
        if ($value instanceof CarbonInterface) {
            return $value;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value);
        }

        return Carbon::parse((string) $value);
    }

    /**
     * Cap per-page within sensible bounds, defaulting to 20.
     */
    private function resolvePerPage(mixed $value): int
    {
        $perPage = (int) ($value ?: self::DEFAULT_PER_PAGE);

        if ($perPage < 1) {
            return self::DEFAULT_PER_PAGE;
        }

        return min($perPage, self::MAX_PER_PAGE);
    }
}
