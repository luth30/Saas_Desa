<?php

namespace App\Livewire\SuperAdmin;

use App\Contracts\Services\SystemLogServiceInterface;
use App\Models\SystemLog;
use App\Models\Tenant;
use App\Traits\StandardPagination;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Super Admin → Log Sistem (Requirements 22.1, 22.3, 22.4, 22.6).
 *
 * Renders a paginated, filterable view of every persisted SystemLog
 * entry across the platform. Filters are bound to the URL via #[Url]
 * so a deep link reproduces the exact same view (Requirement 22.3).
 *
 *   - level (debug|info|warning|error|critical)
 *   - tenant_id (or "platform" for platform-only logs with null tenant)
 *   - user_id (numeric)
 *   - from / to date range (YYYY-MM-DD, parsed by SystemLogService)
 *   - search (matches message or action substring)
 *
 * Clicking a row reveals a slide-over detail panel with the full
 * decoded context payload and stack trace (Requirement 22.4). The
 * "Export CSV" action streams the filtered set via the service's
 * `export()` method (Requirement 22.6).
 *
 * The component does not write to the log table itself; persistence
 * is the responsibility of {@see \App\Services\SystemLogger} and
 * {@see \App\Services\SystemLogService::record()}.
 */
#[Layout('layouts.super-admin', [
    'title' => 'Log Sistem',
    'breadcrumb' => 'Log Sistem',
    'breadcrumbIcon' => 'terminal',
    'subtitle' => 'Audit aktivitas platform dan diagnostik kejadian sistem',
])]
class SystemLogs extends Component
{
    use WithPagination, StandardPagination;

    /** Match the rest of the console's pagination styling. */
    protected string $paginationTheme = 'tailwind';

    #[Url(as: 'level')]
    public string $level = '';

    /**
     * Tenant filter. Accepts either a numeric tenant id or the literal
     * string "platform" to surface entries with `tenant_id IS NULL`
     * (Requirement 22.1 — "Platform" pseudo-tenant for cross-platform
     * events).
     */
    #[Url(as: 'tenant')]
    public string $tenantId = '';

    #[Url(as: 'user')]
    public string $userId = '';

    #[Url(as: 'from')]
    public string $fromDate = '';

    #[Url(as: 'to')]
    public string $toDate = '';

    #[Url(as: 'q')]
    public string $search = '';

    /**
     * Currently selected log id for the detail panel. `null` hides the
     * panel. Not URL-bound — we don't want detail state in shareable
     * links since log ids may not exist after retention purge.
     */
    public ?int $selectedLogId = null;

    /**
     * Reset pagination on any filter change so we don't land on an
     * empty page after narrowing the result set.
     */
    public function updatingLevel(): void
    {
        $this->resetPage();
    }

    public function updatingTenantId(): void
    {
        $this->resetPage();
    }

    public function updatingUserId(): void
    {
        $this->resetPage();
    }

    public function updatingFromDate(): void
    {
        $this->resetPage();
    }

    public function updatingToDate(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Open the detail panel for a specific log entry.
     */
    public function viewDetail(int $id): void
    {
        $this->selectedLogId = $id;
    }

    public function closeDetail(): void
    {
        $this->selectedLogId = null;
    }

    /**
     * Clear every filter and snap back to page 1.
     */
    public function resetFilters(): void
    {
        $this->level = '';
        $this->tenantId = '';
        $this->userId = '';
        $this->fromDate = '';
        $this->toDate = '';
        $this->search = '';
        $this->resetPage();
    }

    /**
     * Stream the currently filtered log set as a CSV download
     * (Requirement 22.6). Livewire 3 supports returning a Symfony
     * StreamedResponse directly from action methods.
     */
    public function export(SystemLogServiceInterface $logs): StreamedResponse
    {
        return $logs->export($this->buildFilters());
    }

    /**
     * Translate the component's UI state into the filter shape the
     * service layer expects. The "platform" tenant id is preserved as
     * a string so the query layer below can detect it.
     *
     * @return array<string, mixed>
     */
    private function buildFilters(): array
    {
        $filters = [];

        if ($this->level !== '') {
            $filters['level'] = $this->level;
        }

        if ($this->tenantId !== '' && $this->tenantId !== 'platform') {
            $filters['tenant_id'] = (int) $this->tenantId;
        }

        if ($this->userId !== '') {
            $filters['user_id'] = (int) $this->userId;
        }

        if ($this->fromDate !== '') {
            $filters['from'] = $this->fromDate;
        }

        if ($this->toDate !== '') {
            // Treat the "to" date as end-of-day so a same-day range
            // includes entries logged later that day.
            $filters['to'] = $this->toDate.' 23:59:59';
        }

        if ($this->search !== '') {
            $filters['search'] = $this->search;
        }

        return $filters;
    }

    public function render(SystemLogServiceInterface $logs): View
    {
        // The service handles level/tenant/user/date/search filtering.
        // The "platform" tenant value (null tenant_id) is special-cased
        // here because it isn't expressible through the standard
        // tenant_id integer filter.
        if ($this->tenantId === 'platform') {
            $paginator = SystemLog::query()
                ->whereNull('tenant_id')
                ->when($this->level !== '', fn ($q) => $q->where('level', $this->level))
                ->when($this->userId !== '', fn ($q) => $q->where('user_id', (int) $this->userId))
                ->when($this->fromDate !== '', fn ($q) => $q->where('created_at', '>=', $this->fromDate))
                ->when($this->toDate !== '', fn ($q) => $q->where('created_at', '<=', $this->toDate.' 23:59:59'))
                ->when($this->search !== '', function ($q): void {
                    $term = '%'.$this->search.'%';
                    $q->where(function ($sub) use ($term): void {
                        $sub->where('message', 'like', $term)
                            ->orWhere('action', 'like', $term);
                    });
                })
                ->with(['tenant', 'user'])
                ->orderByDesc('created_at')
                ->paginate($this->perPage);
        } else {
            $paginator = $logs->query(array_merge(
                $this->buildFilters(),
                ['per_page' => $this->perPage],
            ));

            // Eager-load relations on the paginator collection so the
            // table doesn't N+1 the tenant/user joins.
            $paginator->getCollection()->loadMissing(['tenant', 'user']);
        }

        $selected = $this->selectedLogId
            ? SystemLog::query()->with(['tenant', 'user'])->find($this->selectedLogId)
            : null;

        return view('livewire.super-admin.system-logs', [
            'logs' => $paginator,
            'selected' => $selected,
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name']),
            'levels' => [
                'debug' => 'Debug',
                'info' => 'Info',
                'warning' => 'Warning',
                'error' => 'Error',
                'critical' => 'Critical',
            ],
        ]);
    }
}
