<?php

namespace App\Contracts\Services;

use App\Models\Budget;
use App\Models\BudgetProgram;
use App\Models\Tenant;
use Illuminate\Support\Collection;

interface BudgetServiceInterface
{
    /**
     * Return the latest published-or-draft budget for the given tenant
     * (the record with the highest `year`), or null if the tenant has no
     * budget records.
     */
    public function getCurrentBudget(Tenant $tenant): ?Budget;

    /**
     * Return the budget programs belonging to the tenant's budget for the
     * given year. Returns an empty collection if the tenant has no budget
     * for that year.
     *
     * @return Collection<int, BudgetProgram>
     *
     * @throws \InvalidArgumentException when the year is not a 4-digit
     * integer between 2000 and 2100 inclusive.
     */
    public function getPrograms(Tenant $tenant, int $year): Collection;

    /**
     * Update the progress percentage on a budget program. The percentage
     * must be in the inclusive range [0, 100]; values outside this range
     * are rejected with an InvalidArgumentException.
     *
     * When the new percentage reaches 100, the program's status is
     * automatically transitioned to "completed".
     *
     * @throws \InvalidArgumentException when the percentage is outside
     * the [0, 100] range.
     */
    public function updateProgress(BudgetProgram $program, float $percentage): void;

    /**
     * Return the budget programs for the tenant in the given year, ordered
     * by `start_date` ascending (programs without a start date come last).
     *
     * @return Collection<int, BudgetProgram>
     *
     * @throws \InvalidArgumentException when the year is invalid.
     */
    public function getTimeline(Tenant $tenant, int $year): Collection;

    /**
     * Return a summary of the tenant's budget for the given year:
     *
     * - total_income:    decimal income from the budget record (0 if missing)
     * - total_expense:   decimal expense from the budget record (0 if missing)
     * - balance:         total_income - total_expense
     * - program_count:   number of programs attached to the budget
     * - completion_rate: arithmetic mean of program progress_percentage,
     *                    rounded to 2 decimal places (0 when no programs)
     *
     * @return array{
     *     total_income: float,
     *     total_expense: float,
     *     balance: float,
     *     program_count: int,
     *     completion_rate: float
     * }
     *
     * @throws \InvalidArgumentException when the year is invalid.
     */
    public function getSummary(Tenant $tenant, int $year): array;
}
