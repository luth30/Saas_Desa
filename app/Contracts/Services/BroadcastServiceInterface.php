<?php

namespace App\Contracts\Services;

use App\Models\Broadcast;
use App\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

interface BroadcastServiceInterface
{
    /**
     * Create a new broadcast in `draft` status. The `target_type` is required
     * (one of: all, regional, plan, specific) and `target_filter` carries the
     * structured filter payload for non-`all` targets. The `sender_id` is
     * resolved from the supplied data, or falls back to the authenticated
     * user when omitted.
     *
     * @param  array{
     *     title: string,
     *     content: string,
     *     target_type: string,
     *     sender_id?: int|null,
     *     target_filter?: array<string, mixed>|null,
     *     attachments?: array<int, mixed>|null,
     * }  $data
     */
    public function compose(array $data): Broadcast;

    /**
     * Queue immediate delivery of the broadcast. The broadcast must be in
     * `draft` or `scheduled` status; on dispatch the status transitions to
     * `queued` so it is excluded from the scheduler picker.
     */
    public function sendNow(Broadcast $broadcast): void;

    /**
     * Stamp the broadcast as `scheduled` with the given delivery timestamp.
     * The scheduled command later picks broadcasts whose `scheduled_at` has
     * arrived and dispatches their delivery job.
     */
    public function schedule(Broadcast $broadcast, Carbon $scheduledAt): void;

    /**
     * Resolve the collection of tenants targeted by the broadcast.
     *
     * Target type semantics:
     * - all:      every tenant in the platform
     * - regional: filter by `target_filter.provinsi` and/or `target_filter.kabupaten`
     *             (each may be a string or an array of strings)
     * - plan:     filter by `target_filter.plans` (array of subscription plan names)
     * - specific: filter by `target_filter.tenant_ids` (array of tenant ids)
     *
     * @return Collection<int, Tenant>
     */
    public function targetRecipients(Broadcast $broadcast): Collection;

    /**
     * Return a paginated history of broadcasts, optionally filtered by:
     * - status (draft, scheduled, queued, sent, failed)
     * - target_type (all, regional, plan, specific)
     * - sender_id
     * - from / to (filters on `created_at`)
     *
     * Newest broadcasts come first.
     *
     * @param  array{
     *     status?: string|null,
     *     target_type?: string|null,
     *     sender_id?: int|null,
     *     from?: \DateTimeInterface|string|null,
     *     to?: \DateTimeInterface|string|null,
     *     per_page?: int|null,
     * }  $filters
     */
    public function history(array $filters = []): LengthAwarePaginator;

    /**
     * Aggregate reach + read rate metrics for sent broadcasts in the window
     * [from, to] (inclusive). Returns:
     * - total_reach:        sum of `reach_count`
     * - total_read:         sum of `read_count`
     * - average_read_rate:  read_count / reach_count averaged across
     *                       broadcasts with reach > 0 (in [0.0, 1.0])
     * - broadcasts_count:   number of broadcasts contributing to the window
     *
     * @return array{
     *     total_reach: int,
     *     total_read: int,
     *     average_read_rate: float,
     *     broadcasts_count: int,
     * }
     */
    public function effectivenessSummary(Carbon $from, Carbon $to): array;
}
