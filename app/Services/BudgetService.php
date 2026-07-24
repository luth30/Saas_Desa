<?php

namespace App\Services;

use App\Contracts\Services\BudgetServiceInterface;
use App\Models\Budget;
use App\Models\BudgetProgram;
use App\Models\Tenant;
use Illuminate\Support\Collection;

class BudgetService implements BudgetServiceInterface
{
    /**
     * Inclusive lower bound for valid budget years.
     */
    public const MIN_YEAR = 2000;

    /**
     * Inclusive upper bound for valid budget years.
     */
    public const MAX_YEAR = 2100;

    /**
     * Inclusive lower bound for program progress percentage.
     */
    public const MIN_PROGRESS = 0.0;

    /**
     * Inclusive upper bound for program progress percentage.
     */
    public const MAX_PROGRESS = 100.0;

    /**
     * {@inheritDoc}
     */
    public function getCurrentBudget(Tenant $tenant): ?Budget
    {
        return Budget::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('year')
            ->first();
    }

    /**
     * {@inheritDoc}
     */
    public function getPrograms(Tenant $tenant, int $year): Collection
    {
        $this->assertValidYear($year);

        $budget = $this->findBudget($tenant, $year);

        if ($budget === null) {
            return collect();
        }

        return BudgetProgram::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('budget_id', $budget->id)
            ->get();
    }

    /**
     * {@inheritDoc}
     */
    public function updateProgress(BudgetProgram $program, float $percentage): void
    {
        if ($percentage < self::MIN_PROGRESS || $percentage > self::MAX_PROGRESS) {
            throw new \InvalidArgumentException(
                'progress_percentage must be between '
                . self::MIN_PROGRESS . ' and ' . self::MAX_PROGRESS
                . "; got {$percentage}."
            );
        }

        $program->progress_percentage = $percentage;

        if ($percentage >= self::MAX_PROGRESS) {
            $program->status = 'completed';
        }

        $program->save();
    }

    /**
     * {@inheritDoc}
     */
    public function getTimeline(Tenant $tenant, int $year): Collection
    {
        $this->assertValidYear($year);

        $budget = $this->findBudget($tenant, $year);

        if ($budget === null) {
            return collect();
        }

        return BudgetProgram::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('budget_id', $budget->id)
            ->orderByRaw('start_date IS NULL')
            ->orderBy('start_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * {@inheritDoc}
     */
    public function getSummary(Tenant $tenant, int $year): array
    {
        $this->assertValidYear($year);

        $budget = $this->findBudget($tenant, $year);

        if ($budget === null) {
            return [
                'total_income' => 0.0,
                'total_expense' => 0.0,
                'balance' => 0.0,
                'program_count' => 0,
                'completion_rate' => 0.0,
            ];
        }

        $totalIncome = (float) $budget->total_income;
        $totalExpense = (float) $budget->total_expense;
        $balance = $totalIncome - $totalExpense;

        $programs = BudgetProgram::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('budget_id', $budget->id)
            ->get();

        $programCount = $programs->count();

        $completionRate = $programCount === 0
            ? 0.0
            : round(
                $programs->avg(fn (BudgetProgram $program) => (float) $program->progress_percentage),
                2
            );

        return [
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'balance' => $balance,
            'program_count' => $programCount,
            'completion_rate' => (float) $completionRate,
        ];
    }

    /**
     * Locate the tenant's budget record for the given year, if any.
     */
    private function findBudget(Tenant $tenant, int $year): ?Budget
    {
        return Budget::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('year', $year)
            ->first();
    }

    /**
     * Ensure the given year is a 4-digit integer between MIN_YEAR and
     * MAX_YEAR (inclusive).
     */
    private function assertValidYear(int $year): void
    {
        if ($year < self::MIN_YEAR || $year > self::MAX_YEAR) {
            throw new \InvalidArgumentException(
                'Invalid year: must be a 4-digit integer between '
                . self::MIN_YEAR . ' and ' . self::MAX_YEAR
                . "; got {$year}."
            );
        }
    }
}
