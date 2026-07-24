<?php

namespace App\Livewire\AdminDesa;

use App\Models\Budget;
use App\Models\BudgetProgram;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin-desa', [
    'title' => 'APBDes',
    'breadcrumb' => 'Manajemen APBDes',
    'subtitle' => 'Kelola anggaran dan program desa',
    'breadcrumbIcon' => 'account_balance',
])]
class BudgetManagement extends Component
{
    public int $selectedYear;

    public bool $showBudgetForm = false;
    public ?int $editingBudgetId = null;
    public string $total_income = '';
    public string $total_expense = '';
    public bool $budget_is_published = false;

    public bool $showProgramForm = false;
    public ?int $editingProgramId = null;
    public string $program_name = '';
    public string $program_description = '';
    public string $allocated_amount = '';
    public string $spent_amount = '0';
    public string $progress_percentage = '0';
    public string $program_status = 'planned';

    public function mount(): void
    {
        $this->selectedYear = (int) date('Y');
    }

    protected function budgetRules(): array
    {
        return [
            'total_income' => ['required', 'numeric', 'min:0'],
            'total_expense' => ['required', 'numeric', 'min:0'],
            'budget_is_published' => ['boolean'],
        ];
    }

    protected function programRules(): array
    {
        return [
            'program_name' => ['required', 'string', 'max:255'],
            'program_description' => ['nullable', 'string', 'max:1000'],
            'allocated_amount' => ['required', 'numeric', 'min:0'],
            'spent_amount' => ['required', 'numeric', 'min:0'],
            'progress_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'program_status' => ['required', 'string', 'in:planned,in_progress,completed'],
        ];
    }

    public function createBudget(): void
    {
        $this->resetBudgetForm();
        $this->showBudgetForm = true;
    }

    public function editBudget(int $id): void
    {
        $tenant = currentTenant();
        $budget = Budget::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->findOrFail($id);

        $this->editingBudgetId = $budget->id;
        $this->total_income = (string) $budget->total_income;
        $this->total_expense = (string) $budget->total_expense;
        $this->budget_is_published = $budget->is_published;
        $this->showBudgetForm = true;
    }

    public function saveBudget(): void
    {
        $this->validate($this->budgetRules());
        $tenant = currentTenant();

        $data = [
            'total_income' => (float) $this->total_income,
            'total_expense' => (float) $this->total_expense,
            'is_published' => $this->budget_is_published,
        ];

        if ($this->editingBudgetId) {
            $budget = Budget::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->findOrFail($this->editingBudgetId);
            $budget->update($data);
        } else {
            $data['tenant_id'] = $tenant->id;
            $data['year'] = $this->selectedYear;
            Budget::withoutTenantScope()->create($data);
        }

        $this->resetBudgetForm();
        $this->showBudgetForm = false;
        session()->flash('success', 'Data anggaran berhasil disimpan.');
    }

    public function createProgram(): void
    {
        $this->resetProgramForm();
        $this->showProgramForm = true;
    }

    public function editProgram(int $id): void
    {
        $tenant = currentTenant();
        $program = BudgetProgram::where('tenant_id', $tenant->id)->findOrFail($id);

        $this->editingProgramId = $program->id;
        $this->program_name = $program->name;
        $this->program_description = $program->description ?? '';
        $this->allocated_amount = (string) $program->allocated_amount;
        $this->spent_amount = (string) $program->spent_amount;
        $this->progress_percentage = (string) $program->progress_percentage;
        $this->program_status = $program->status;
        $this->showProgramForm = true;
    }

    public function saveProgram(): void
    {
        $this->validate($this->programRules());
        $tenant = currentTenant();

        $budget = Budget::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('year', $this->selectedYear)
            ->first();

        if (!$budget) {
            session()->flash('error', 'Buat data anggaran terlebih dahulu untuk tahun ini.');
            return;
        }

        $data = [
            'name' => $this->program_name,
            'description' => $this->program_description ?: null,
            'allocated_amount' => (float) $this->allocated_amount,
            'spent_amount' => (float) $this->spent_amount,
            'progress_percentage' => (float) $this->progress_percentage,
            'status' => $this->program_status,
        ];

        if ($this->editingProgramId) {
            $program = BudgetProgram::where('tenant_id', $tenant->id)->findOrFail($this->editingProgramId);
            $program->update($data);
        } else {
            $data['budget_id'] = $budget->id;
            $data['tenant_id'] = $tenant->id;
            BudgetProgram::create($data);
        }

        $this->resetProgramForm();
        $this->showProgramForm = false;
        session()->flash('success', 'Program berhasil disimpan.');
    }

    public function deleteProgram(int $id): void
    {
        $tenant = currentTenant();
        BudgetProgram::where('tenant_id', $tenant->id)->where('id', $id)->delete();
    }

    public function cancelBudget(): void
    {
        $this->resetBudgetForm();
        $this->showBudgetForm = false;
    }

    public function cancelProgram(): void
    {
        $this->resetProgramForm();
        $this->showProgramForm = false;
    }

    private function resetBudgetForm(): void
    {
        $this->editingBudgetId = null;
        $this->total_income = '';
        $this->total_expense = '';
        $this->budget_is_published = false;
    }

    private function resetProgramForm(): void
    {
        $this->editingProgramId = null;
        $this->program_name = '';
        $this->program_description = '';
        $this->allocated_amount = '';
        $this->spent_amount = '0';
        $this->progress_percentage = '0';
        $this->program_status = 'planned';
    }

    public function render(): View
    {
        $tenant = currentTenant();

        $budget = Budget::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('year', $this->selectedYear)
            ->first();

        $programs = [];
        if ($budget) {
            $programs = BudgetProgram::where('tenant_id', $tenant->id)
                ->where('budget_id', $budget->id)
                ->orderBy('name')
                ->get();
        }

        return view('livewire.admin-desa.budget-management', [
            'budget' => $budget,
            'programs' => $programs,
        ]);
    }
}
