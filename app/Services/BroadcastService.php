<?php

namespace App\Services;

use App\Contracts\Services\BroadcastServiceInterface;
use App\Jobs\SendBroadcastJob;
use App\Models\Broadcast;
use App\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class BroadcastService implements BroadcastServiceInterface
{
    /**
     * Default page size for the history table (Requirement 26.9).
     */
    public const DEFAULT_HISTORY_PER_PAGE = 20;

    /**
     * Maximum page size (Requirement 26.10).
     */
    public const MAX_HISTORY_PER_PAGE = 100;

    /**
     * Recognised target types per Requirement 21.2.
     */
    public const TARGET_ALL = 'all';
    public const TARGET_REGIONAL = 'regional';
    public const TARGET_PLAN = 'plan';
    public const TARGET_SPECIFIC = 'specific';

    /**
     * @var array<int, string>
     */
    public const TARGET_TYPES = [
        self::TARGET_ALL,
        self::TARGET_REGIONAL,
        self::TARGET_PLAN,
        self::TARGET_SPECIFIC,
    ];

    /**
     * {@inheritDoc}
     */
    public function compose(array $data): Broadcast
    {
        $targetType = (string) ($data['target_type'] ?? '');
        if (! in_array($targetType, self::TARGET_TYPES, true)) {
            throw new InvalidArgumentException("Unknown broadcast target_type: {$targetType}");
        }

        $senderId = $data['sender_id'] ?? Auth::id();
        if ($senderId === null) {
            throw new InvalidArgumentException(
                'A sender_id is required to compose a broadcast (provide explicitly or authenticate first).'
            );
        }

        $broadcast = new Broadcast();
        $broadcast->sender_id = (int) $senderId;
        $broadcast->title = (string) ($data['title'] ?? '');
        $broadcast->content = (string) ($data['content'] ?? '');
        $broadcast->target_type = $targetType;
        $broadcast->target_filter = $data['target_filter'] ?? null;
        $broadcast->attachments = $data['attachments'] ?? null;
        // Per Requirement 21.5, broadcasts saved without sending stay in draft.
        $broadcast->status = 'draft';
        $broadcast->scheduled_at = null;
        $broadcast->sent_at = null;
        $broadcast->reach_count = 0;
        $broadcast->read_count = 0;
        $broadcast->save();

        return $broadcast;
    }

    /**
     * {@inheritDoc}
     */
    public function sendNow(Broadcast $broadcast): void
    {
        // Stamp as `queued` so the scheduled-broadcasts command does not
        // re-pick it, and reset any previous scheduled timestamp.
        $broadcast->forceFill([
            'status' => 'queued',
            'scheduled_at' => null,
        ])->save();

        SendBroadcastJob::dispatch($broadcast);
    }

    /**
     * {@inheritDoc}
     */
    public function schedule(Broadcast $broadcast, Carbon $scheduledAt): void
    {
        $broadcast->forceFill([
            'status' => 'scheduled',
            'scheduled_at' => $scheduledAt,
        ])->save();
    }

    /**
     * {@inheritDoc}
     */
    public function targetRecipients(Broadcast $broadcast): Collection
    {
        $filter = is_array($broadcast->target_filter) ? $broadcast->target_filter : [];

        return match ($broadcast->target_type) {
            self::TARGET_ALL => Tenant::query()->get(),
            self::TARGET_REGIONAL => $this->resolveRegional($filter),
            self::TARGET_PLAN => $this->resolvePlan($filter),
            self::TARGET_SPECIFIC => $this->resolveSpecific($filter),
            default => collect(),
        };
    }

    /**
     * {@inheritDoc}
     */
    public function history(array $filters = []): LengthAwarePaginator
    {
        $query = Broadcast::query()->orderByDesc('created_at');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['target_type'])) {
            $query->where('target_type', $filters['target_type']);
        }

        if (! empty($filters['sender_id'])) {
            $query->where('sender_id', (int) $filters['sender_id']);
        }

        if (! empty($filters['from'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['from']));
        }

        if (! empty($filters['to'])) {
            $query->where('created_at', '<=', Carbon::parse($filters['to']));
        }

        $perPage = (int) ($filters['per_page'] ?? self::DEFAULT_HISTORY_PER_PAGE);
        if ($perPage <= 0) {
            $perPage = self::DEFAULT_HISTORY_PER_PAGE;
        }
        $perPage = min($perPage, self::MAX_HISTORY_PER_PAGE);

        return $query->paginate($perPage);
    }

    /**
     * {@inheritDoc}
     */
    public function effectivenessSummary(Carbon $from, Carbon $to): array
    {
        $broadcasts = Broadcast::query()
            ->where('status', 'sent')
            ->whereNotNull('sent_at')
            ->whereBetween('sent_at', [$from, $to])
            ->get(['reach_count', 'read_count']);

        $totalReach = (int) $broadcasts->sum('reach_count');
        $totalRead = (int) $broadcasts->sum('read_count');

        $contributing = $broadcasts->filter(fn (Broadcast $b) => (int) $b->reach_count > 0);
        $averageReadRate = 0.0;
        if ($contributing->isNotEmpty()) {
            $averageReadRate = (float) $contributing
                ->map(fn (Broadcast $b) => (int) $b->read_count / (int) $b->reach_count)
                ->avg();
        }

        return [
            'total_reach' => $totalReach,
            'total_read' => $totalRead,
            'average_read_rate' => round($averageReadRate, 4),
            'broadcasts_count' => $broadcasts->count(),
        ];
    }

    /**
     * Resolve tenants by `provinsi` and/or `kabupaten` filters. Both keys are
     * optional; missing keys do not constrain the query. Each may be a
     * string or an array of strings.
     *
     * @param  array<string, mixed>  $filter
     * @return Collection<int, Tenant>
     */
    private function resolveRegional(array $filter): Collection
    {
        $query = Tenant::query();

        $hasFilter = false;

        if (! empty($filter['provinsi'])) {
            $query->whereIn('provinsi', (array) $filter['provinsi']);
            $hasFilter = true;
        }

        if (! empty($filter['kabupaten'])) {
            $query->whereIn('kabupaten', (array) $filter['kabupaten']);
            $hasFilter = true;
        }

        // A regional broadcast without a region is a misconfiguration; rather
        // than blasting every tenant we return an empty collection.
        if (! $hasFilter) {
            return collect();
        }

        return $query->get();
    }

    /**
     * Resolve tenants by subscription plan list.
     *
     * @param  array<string, mixed>  $filter
     * @return Collection<int, Tenant>
     */
    private function resolvePlan(array $filter): Collection
    {
        $plans = (array) ($filter['plans'] ?? []);
        if ($plans === []) {
            return collect();
        }

        return Tenant::query()
            ->whereIn('subscription_plan', $plans)
            ->get();
    }

    /**
     * Resolve tenants by explicit id list.
     *
     * @param  array<string, mixed>  $filter
     * @return Collection<int, Tenant>
     */
    private function resolveSpecific(array $filter): Collection
    {
        $ids = (array) ($filter['tenant_ids'] ?? []);
        $ids = array_values(array_filter(array_map('intval', $ids), fn (int $id) => $id > 0));
        if ($ids === []) {
            return collect();
        }

        return Tenant::query()
            ->whereIn('id', $ids)
            ->get();
    }
}
