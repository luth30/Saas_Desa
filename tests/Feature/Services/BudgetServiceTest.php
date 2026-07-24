<?php

namespace Tests\Feature\Services;

use App\Contracts\Services\BudgetServiceInterface;
use App\Models\Budget;
use App\Models\BudgetProgram;
use App\Models\Tenant;
use App\Services\BudgetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): BudgetService
    {
        return app(BudgetService::class);
    }

    private function createTenant(array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => 'Desa Sukamaju',
            'slug' => 'desa-sukamaju',
            'domain' => 'desa-sukamaju.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
        ], $overrides));
    }

    private function createBudget(Tenant $tenant, int $year, array $overrides = []): Budget
    {
        return Budget::create(array_merge([
            'tenant_id' => $tenant->id,
            'year' => $year,
            'total_income' => 0,
            'total_expense' => 0,
            'is_published' => false,
        ], $overrides));
    }

    private function createProgram(Tenant $tenant, Budget $budget, array $overrides = []): BudgetProgram
    {
        return BudgetProgram::create(array_merge([
            'tenant_id' => $tenant->id,
            'budget_id' => $budget->id,
            'name' => 'Program X',
            'allocated_amount' => 100,
            'spent_amount' => 0,
            'progress_percentage' => 0,
            'status' => 'planned',
        ], $overrides));
    }

    // --- container binding ------------------------------------------------

    public function test_interface_resolves_to_budget_service(): void
    {
        $this->assertInstanceOf(BudgetService::class, app(BudgetServiceInterface::class));
    }

    // --- getCurrentBudget --------------------------------------------------

    public function test_get_current_budget_returns_latest_year(): void
    {
        $tenant = $this->createTenant();
        $this->createBudget($tenant, 2023);
        $this->createBudget($tenant, 2025);
        $this->createBudget($tenant, 2024);

        $current = $this->service()->getCurrentBudget($tenant);

        $this->assertNotNull($current);
        $this->assertSame(2025, $current->year);
    }

    public function test_get_current_budget_returns_null_when_no_records(): void
    {
        $tenant = $this->createTenant();

        $this->assertNull($this->service()->getCurrentBudget($tenant));
    }

    public function test_get_current_budget_only_returns_records_for_given_tenant(): void
    {
        $tenantA = $this->createTenant();
        $tenantB = $this->createTenant([
            'name' => 'Desa Lain',
            'slug' => 'desa-lain',
            'domain' => 'desa-lain.smartvillage.id',
        ]);

        $this->createBudget($tenantB, 2099);
        $this->createBudget($tenantA, 2024);

        $current = $this->service()->getCurrentBudget($tenantA);

        $this->assertNotNull($current);
        $this->assertSame($tenantA->id, $current->tenant_id);
        $this->assertSame(2024, $current->year);
    }

    // --- getPrograms -------------------------------------------------------

    public function test_get_programs_returns_programs_for_given_year(): void
    {
        $tenant = $this->createTenant();
        $budget2024 = $this->createBudget($tenant, 2024);
        $budget2025 = $this->createBudget($tenant, 2025);

        $this->createProgram($tenant, $budget2024, ['name' => 'A']);
        $this->createProgram($tenant, $budget2024, ['name' => 'B']);
        $this->createProgram($tenant, $budget2025, ['name' => 'C']);

        $programs = $this->service()->getPrograms($tenant, 2024);

        $this->assertCount(2, $programs);
        $this->assertEqualsCanonicalizing(['A', 'B'], $programs->pluck('name')->all());
    }

    public function test_get_programs_returns_empty_collection_when_no_budget(): void
    {
        $tenant = $this->createTenant();

        $programs = $this->service()->getPrograms($tenant, 2024);

        $this->assertTrue($programs->isEmpty());
    }

    public function test_get_programs_throws_for_invalid_year(): void
    {
        $tenant = $this->createTenant();

        $this->expectException(\InvalidArgumentException::class);
        $this->service()->getPrograms($tenant, 1999);
    }

    public function test_get_programs_throws_for_year_above_max(): void
    {
        $tenant = $this->createTenant();

        $this->expectException(\InvalidArgumentException::class);
        $this->service()->getPrograms($tenant, 2101);
    }

    public function test_get_programs_accepts_boundary_years(): void
    {
        $tenant = $this->createTenant();

        // Both calls should not throw and return empty collections.
        $this->assertTrue($this->service()->getPrograms($tenant, 2000)->isEmpty());
        $this->assertTrue($this->service()->getPrograms($tenant, 2100)->isEmpty());
    }

    // --- updateProgress ----------------------------------------------------

    public function test_update_progress_persists_new_percentage(): void
    {
        $tenant = $this->createTenant();
        $budget = $this->createBudget($tenant, 2024);
        $program = $this->createProgram($tenant, $budget, ['progress_percentage' => 10]);

        $this->service()->updateProgress($program, 42.5);

        $program->refresh();
        $this->assertSame(42.5, (float) $program->progress_percentage);
        $this->assertSame('planned', $program->status);
    }

    public function test_update_progress_marks_completed_at_one_hundred(): void
    {
        $tenant = $this->createTenant();
        $budget = $this->createBudget($tenant, 2024);
        $program = $this->createProgram($tenant, $budget, [
            'progress_percentage' => 50,
            'status' => 'in_progress',
        ]);

        $this->service()->updateProgress($program, 100);

        $program->refresh();
        $this->assertSame(100.0, (float) $program->progress_percentage);
        $this->assertSame('completed', $program->status);
    }

    public function test_update_progress_throws_for_negative_percentage(): void
    {
        $tenant = $this->createTenant();
        $budget = $this->createBudget($tenant, 2024);
        $program = $this->createProgram($tenant, $budget);

        $this->expectException(\InvalidArgumentException::class);
        $this->service()->updateProgress($program, -0.1);
    }

    public function test_update_progress_throws_above_one_hundred(): void
    {
        $tenant = $this->createTenant();
        $budget = $this->createBudget($tenant, 2024);
        $program = $this->createProgram($tenant, $budget);

        $this->expectException(\InvalidArgumentException::class);
        $this->service()->updateProgress($program, 100.01);
    }

    public function test_update_progress_accepts_boundary_values(): void
    {
        $tenant = $this->createTenant();
        $budget = $this->createBudget($tenant, 2024);
        $program = $this->createProgram($tenant, $budget, ['progress_percentage' => 50]);

        $this->service()->updateProgress($program, 0.0);
        $program->refresh();
        $this->assertSame(0.0, (float) $program->progress_percentage);

        $this->service()->updateProgress($program, 100.0);
        $program->refresh();
        $this->assertSame(100.0, (float) $program->progress_percentage);
    }

    // --- getTimeline -------------------------------------------------------

    public function test_get_timeline_orders_programs_by_start_date_with_nulls_last(): void
    {
        $tenant = $this->createTenant();
        $budget = $this->createBudget($tenant, 2024);

        $this->createProgram($tenant, $budget, [
            'name' => 'No Date',
            'start_date' => null,
        ]);
        $this->createProgram($tenant, $budget, [
            'name' => 'March',
            'start_date' => '2024-03-01',
        ]);
        $this->createProgram($tenant, $budget, [
            'name' => 'January',
            'start_date' => '2024-01-15',
        ]);

        $timeline = $this->service()->getTimeline($tenant, 2024);

        $this->assertSame(
            ['January', 'March', 'No Date'],
            $timeline->pluck('name')->all()
        );
    }

    public function test_get_timeline_returns_empty_collection_when_no_budget(): void
    {
        $tenant = $this->createTenant();

        $this->assertTrue($this->service()->getTimeline($tenant, 2024)->isEmpty());
    }

    public function test_get_timeline_throws_for_invalid_year(): void
    {
        $tenant = $this->createTenant();

        $this->expectException(\InvalidArgumentException::class);
        $this->service()->getTimeline($tenant, 1500);
    }

    // --- getSummary --------------------------------------------------------

    public function test_get_summary_calculates_balance_and_completion_rate(): void
    {
        $tenant = $this->createTenant();
        $budget = $this->createBudget($tenant, 2024, [
            'total_income' => 1000.50,
            'total_expense' => 250.25,
        ]);

        $this->createProgram($tenant, $budget, ['progress_percentage' => 30]);
        $this->createProgram($tenant, $budget, ['progress_percentage' => 60]);
        $this->createProgram($tenant, $budget, ['progress_percentage' => 90]);

        $summary = $this->service()->getSummary($tenant, 2024);

        $this->assertSame(1000.50, $summary['total_income']);
        $this->assertSame(250.25, $summary['total_expense']);
        $this->assertSame(750.25, $summary['balance']);
        $this->assertSame(3, $summary['program_count']);
        $this->assertSame(60.0, $summary['completion_rate']);
    }

    public function test_get_summary_rounds_completion_rate_to_two_decimals(): void
    {
        $tenant = $this->createTenant();
        $budget = $this->createBudget($tenant, 2024);

        // mean = (10 + 20 + 33) / 3 = 21.0
        // mean = (10 + 11 + 11) / 3 = 10.6666... → 10.67
        $this->createProgram($tenant, $budget, ['progress_percentage' => 10]);
        $this->createProgram($tenant, $budget, ['progress_percentage' => 11]);
        $this->createProgram($tenant, $budget, ['progress_percentage' => 11]);

        $summary = $this->service()->getSummary($tenant, 2024);

        $this->assertSame(10.67, $summary['completion_rate']);
    }

    public function test_get_summary_returns_zero_completion_rate_when_no_programs(): void
    {
        $tenant = $this->createTenant();
        $this->createBudget($tenant, 2024, [
            'total_income' => 500,
            'total_expense' => 100,
        ]);

        $summary = $this->service()->getSummary($tenant, 2024);

        $this->assertSame(500.0, $summary['total_income']);
        $this->assertSame(100.0, $summary['total_expense']);
        $this->assertSame(400.0, $summary['balance']);
        $this->assertSame(0, $summary['program_count']);
        $this->assertSame(0.0, $summary['completion_rate']);
    }

    public function test_get_summary_returns_zeros_when_no_budget_record(): void
    {
        $tenant = $this->createTenant();

        $summary = $this->service()->getSummary($tenant, 2024);

        $this->assertSame([
            'total_income' => 0.0,
            'total_expense' => 0.0,
            'balance' => 0.0,
            'program_count' => 0,
            'completion_rate' => 0.0,
        ], $summary);
    }

    public function test_get_summary_throws_for_year_below_minimum(): void
    {
        $tenant = $this->createTenant();

        $this->expectException(\InvalidArgumentException::class);
        $this->service()->getSummary($tenant, 1999);
    }

    public function test_get_summary_throws_for_year_above_maximum(): void
    {
        $tenant = $this->createTenant();

        $this->expectException(\InvalidArgumentException::class);
        $this->service()->getSummary($tenant, 2101);
    }
}
