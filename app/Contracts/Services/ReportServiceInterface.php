<?php

namespace App\Contracts\Services;

use App\Models\Report;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

interface ReportServiceInterface
{
    /**
     * Create a new citizen report with optional photo attachments and
     * optional geographic coordinates. Photos are persisted under
     * `tenants/{tenant_id}/reports/{report_id}/` and a map marker with
     * category "laporan" is created when coordinates are provided.
     *
     * The entire operation runs inside a single database transaction. If
     * any step fails, the transaction is rolled back and any photos that
     * were already uploaded are removed from storage.
     *
     * @param  array{
     *     title: string,
     *     description: string,
     *     category: string,
     *     latitude?: float|string|null,
     *     longitude?: float|string|null,
     *     address?: string|null,
     *     photos?: array<int, UploadedFile>,
     * }  $data
     */
    public function create(Tenant $tenant, User $reporter, array $data): Report;

    /**
     * Transition a report to the given status, optionally attaching an
     * admin note. Throws InvalidStatusTransitionException when the
     * requested transition is not allowed by the report state machine.
     */
    public function updateStatus(Report $report, string $status, ?string $note = null): void;

    /**
     * Paginated list of reports for the given tenant, optionally
     * filtered by status. Default page size is 20.
     */
    public function getByTenant(Tenant $tenant, ?string $status = null): LengthAwarePaginator;

    /**
     * All reports submitted by the given reporter, ordered by newest first.
     *
     * @return Collection<int, Report>
     */
    public function getByReporter(User $reporter): Collection;

    /**
     * Aggregated statistics for the given tenant: total report count and
     * counts grouped by status (pending, in_progress, resolved, rejected).
     *
     * @return array{
     *     total: int,
     *     pending: int,
     *     in_progress: int,
     *     resolved: int,
     *     rejected: int,
     * }
     */
    public function getStatistics(Tenant $tenant): array;

    /**
     * Attach a single photo to an existing report, storing it in the
     * tenant-scoped path and creating the corresponding ReportPhoto record.
     */
    public function attachPhoto(Report $report, UploadedFile $file): void;
}
