<?php

namespace App\Livewire\Public;

use App\Services\BudgetService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public', ['title' => 'APBDes - Transparansi Anggaran'])]
class BudgetPage extends Component
{
    public int $selectedYear;

    public function mount(): void
    {
        $this->selectedYear = (int) date('Y');
    }

    public function updatedSelectedYear(): void
    {
        // Livewire will re-render automatically
    }

    public function render(): View
    {
        $tenant = currentTenant();
        $budgetService = app(BudgetService::class);

        $summary = $budgetService->getSummary($tenant, $this->selectedYear);
        $programs = $budgetService->getPrograms($tenant, $this->selectedYear);
        $timeline = $budgetService->getTimeline($tenant, $this->selectedYear);
        $budget = $budgetService->getCurrentBudget($tenant);

        // Get available years for the year selector
        $availableYears = \App\Models\Budget::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('year')
            ->pluck('year')
            ->toArray();

        // If no budgets exist, show current year
        if (empty($availableYears)) {
            $availableYears = [$this->selectedYear];
        }

        // Get the specific budget for the selected year (for breakdown data)
        $currentBudget = \App\Models\Budget::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('year', $this->selectedYear)
            ->first();

        $incomeBreakdown = $currentBudget?->income_breakdown ?? [];
        $expenseBreakdown = $currentBudget?->expense_breakdown ?? [];

        return view('livewire.public.budget-page', [
            'summary' => $summary,
            'programs' => $programs,
            'timeline' => $timeline,
            'availableYears' => $availableYears,
            'incomeBreakdown' => $incomeBreakdown,
            'expenseBreakdown' => $expenseBreakdown,
        ]);
    }
}
