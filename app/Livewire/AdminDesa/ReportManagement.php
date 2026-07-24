<?php

namespace App\Livewire\AdminDesa;

use App\Contracts\Services\ReportServiceInterface;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Report;
use App\Services\ReportService;
use App\Traits\StandardPagination;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin-desa', [
    'title' => 'Laporan',
    'breadcrumb' => 'Manajemen Laporan',
    'subtitle' => 'Kelola laporan warga',
    'breadcrumbIcon' => 'report',
])]
class ReportManagement extends Component
{
    use WithPagination, StandardPagination;

    public string $filterStatus = '';
    public string $adminNote = '';
    public ?int $activeReportId = null;

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function showNoteInput(int $reportId): void
    {
        $this->activeReportId = $reportId;
        $this->adminNote = '';
    }

    public function cancelNote(): void
    {
        $this->activeReportId = null;
        $this->adminNote = '';
    }

    public function updateStatus(int $reportId, string $newStatus): void
    {
        $tenant = currentTenant();
        $report = Report::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->findOrFail($reportId);

        /** @var ReportServiceInterface $reportService */
        $reportService = app(ReportServiceInterface::class);

        try {
            $reportService->updateStatus(
                $report,
                $newStatus,
                $this->adminNote ?: null
            );
            session()->flash('success', 'Status laporan berhasil diperbarui.');
        } catch (InvalidStatusTransitionException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->activeReportId = null;
        $this->adminNote = '';
    }

    /**
     * Get valid transitions for a given status.
     */
    public function getValidTransitions(string $currentStatus): array
    {
        return ReportService::VALID_TRANSITIONS[$currentStatus] ?? [];
    }

    public function render(): View
    {
        $tenant = currentTenant();

        $query = Report::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->with('reporter')
            ->orderByDesc('created_at');

        if ($this->filterStatus) {
            $query->where('status', $this->filterStatus);
        }

        $reports = $query->paginate($this->perPage);

        return view('livewire.admin-desa.report-management', [
            'reports' => $reports,
            'validTransitions' => ReportService::VALID_TRANSITIONS,
        ]);
    }
}
