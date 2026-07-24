<?php

namespace Tests\Feature\Services;

use App\Contracts\Services\ReportServiceInterface;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\MapMarker;
use App\Models\Report;
use App\Models\ReportPhoto;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Make sure no tenant context leaks between tests; the service
        // binds tenant_id explicitly so we don't want auto-assignment to
        // mask a missing parameter.
        app()->forgetInstance('currentTenant');

        Storage::fake('local');
    }

    private function service(): ReportService
    {
        return app(ReportService::class);
    }

    private function createTenant(array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => 'Desa Sukamaju',
            'slug' => 'desa-sukamaju',
            'domain' => 'desa-sukamaju.smartvillage.id',
            'is_active' => true,
            'subscription_plan' => 'free',
            'subscription_expires_at' => null,
        ], $overrides));
    }

    private function createWarga(Tenant $tenant, array $overrides = []): User
    {
        static $counter = 0;
        $counter++;

        return User::create(array_merge([
            'name' => 'Warga ' . $counter,
            'email' => "warga{$counter}@example.test",
            'password' => Hash::make('secret-password'),
            'tenant_id' => $tenant->id,
            'role' => 'warga',
            'is_active' => true,
        ], $overrides));
    }

    private function reportData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Lampu jalan padam di RT 03',
            'description' => 'Sudah dua malam lampu di depan masjid mati.',
            'category' => 'infrastruktur',
        ], $overrides);
    }

    // --- container binding ------------------------------------------------

    public function test_service_is_bound_to_interface(): void
    {
        $this->assertInstanceOf(
            ReportService::class,
            app(ReportServiceInterface::class)
        );
    }

    // --- create -----------------------------------------------------------

    public function test_create_persists_report_with_status_pending(): void
    {
        $tenant = $this->createTenant();
        $reporter = $this->createWarga($tenant);

        $report = $this->service()->create($tenant, $reporter, $this->reportData());

        $this->assertSame('pending', $report->status);
        $this->assertSame($tenant->id, $report->tenant_id);
        $this->assertSame($reporter->id, $report->reporter_id);
        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'pending',
            'tenant_id' => $tenant->id,
        ]);
    }

    public function test_create_returns_report_with_photos_loaded(): void
    {
        $tenant = $this->createTenant();
        $reporter = $this->createWarga($tenant);

        $report = $this->service()->create($tenant, $reporter, $this->reportData([
            'photos' => [
                UploadedFile::fake()->image('lampu.jpg'),
            ],
        ]));

        $this->assertTrue($report->relationLoaded('photos'));
        $this->assertCount(1, $report->photos);
    }

    public function test_create_stores_photos_under_tenant_scoped_path(): void
    {
        $tenant = $this->createTenant();
        $reporter = $this->createWarga($tenant);

        $report = $this->service()->create($tenant, $reporter, $this->reportData([
            'photos' => [
                UploadedFile::fake()->image('foto1.jpg'),
                UploadedFile::fake()->image('foto2.png'),
            ],
        ]));

        $expectedPrefix = "tenants/{$tenant->id}/reports/{$report->id}/";

        $this->assertCount(2, $report->photos);

        foreach ($report->photos as $photo) {
            $this->assertStringStartsWith(
                $expectedPrefix,
                $photo->path,
                'Photo path must be under the tenant- and report-scoped directory.'
            );
            Storage::disk('local')->assertExists($photo->path);
            $this->assertGreaterThan(0, $photo->size);
        }

        $this->assertDatabaseCount('report_photos', 2);
    }

    public function test_create_records_original_filename_and_size(): void
    {
        $tenant = $this->createTenant();
        $reporter = $this->createWarga($tenant);

        $upload = UploadedFile::fake()->image('lampu-rt03.jpg');

        $report = $this->service()->create($tenant, $reporter, $this->reportData([
            'photos' => [$upload],
        ]));

        $photo = $report->photos->first();

        $this->assertSame('lampu-rt03.jpg', $photo->filename);
        $this->assertSame((int) $upload->getSize(), (int) $photo->size);
    }

    public function test_create_creates_map_marker_when_coordinates_provided(): void
    {
        $tenant = $this->createTenant();
        $reporter = $this->createWarga($tenant);

        $report = $this->service()->create($tenant, $reporter, $this->reportData([
            'latitude' => -6.20000000,
            'longitude' => 106.81666700,
            'address' => 'Jl. Merdeka No. 1',
        ]));

        $marker = MapMarker::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('category', 'laporan')
            ->first();

        $this->assertNotNull($marker, 'Expected a "laporan" map marker to be created.');
        $this->assertSame($report->title, $marker->name);
        $this->assertSame((float) $report->latitude, (float) $marker->latitude);
        $this->assertSame((float) $report->longitude, (float) $marker->longitude);
        $this->assertSame($report->id, $marker->metadata['report_id']);
        $this->assertSame('pending', $marker->metadata['status']);
    }

    public function test_create_does_not_create_map_marker_when_coordinates_missing(): void
    {
        $tenant = $this->createTenant();
        $reporter = $this->createWarga($tenant);

        $this->service()->create($tenant, $reporter, $this->reportData());

        $this->assertSame(
            0,
            MapMarker::withoutTenantScope()->where('tenant_id', $tenant->id)->count(),
        );
    }

    public function test_create_rolls_back_and_removes_uploaded_photos_on_failure(): void
    {
        $tenant = $this->createTenant();
        $reporter = $this->createWarga($tenant);

        // Force the map marker step (which runs after photo storage) to
        // fail exactly once so we can verify the transaction is rolled
        // back and the already-uploaded photos are cleaned up. Using a
        // one-shot flag keeps the listener registered (so we don't have
        // to re-bootstrap the trait) but inert for any later tests.
        $shouldFail = true;
        MapMarker::creating(function () use (&$shouldFail): void {
            if ($shouldFail) {
                $shouldFail = false;
                throw new \RuntimeException('Simulated failure during marker creation.');
            }
        });

        $payload = $this->reportData([
            'latitude' => -6.20000000,
            'longitude' => 106.81666700,
            'photos' => [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
            ],
        ]);

        try {
            $this->service()->create($tenant, $reporter, $payload);
            $this->fail('Expected create() to propagate the underlying exception.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated failure during marker creation.', $e->getMessage());
        }

        // No report, no photos, no markers should remain.
        $this->assertSame(
            0,
            Report::withoutTenantScope()->where('tenant_id', $tenant->id)->count(),
        );
        $this->assertSame(0, ReportPhoto::count());
        $this->assertSame(
            0,
            MapMarker::withoutTenantScope()->where('tenant_id', $tenant->id)->count(),
        );

        // And every photo file we wrote during the failed transaction
        // must be cleaned up (Requirement 6.6).
        $tenantDir = "tenants/{$tenant->id}";
        $remaining = Storage::disk('local')->allFiles($tenantDir);
        $this->assertSame(
            [],
            $remaining,
            'Orphaned photos should be removed after a transaction rollback.'
        );
    }

    // --- updateStatus -----------------------------------------------------

    public function test_update_status_pending_to_in_progress_succeeds(): void
    {
        $tenant = $this->createTenant();
        $reporter = $this->createWarga($tenant);
        $report = $this->service()->create($tenant, $reporter, $this->reportData());

        $this->service()->updateStatus($report, 'in_progress');

        $report->refresh();
        $this->assertSame('in_progress', $report->status);
        $this->assertNull($report->resolved_at);
    }

    public function test_update_status_to_resolved_sets_resolved_at(): void
    {
        $tenant = $this->createTenant();
        $reporter = $this->createWarga($tenant);
        $report = $this->service()->create($tenant, $reporter, $this->reportData());

        $this->service()->updateStatus($report, 'in_progress');
        $report->refresh();
        $this->service()->updateStatus($report, 'resolved');

        $report->refresh();
        $this->assertSame('resolved', $report->status);
        $this->assertNotNull($report->resolved_at);
    }

    public function test_update_status_stores_admin_note_when_provided(): void
    {
        $tenant = $this->createTenant();
        $reporter = $this->createWarga($tenant);
        $report = $this->service()->create($tenant, $reporter, $this->reportData());

        $this->service()->updateStatus(
            $report,
            'rejected',
            'Bukan kewenangan desa, sudah diteruskan ke kecamatan.'
        );

        $report->refresh();
        $this->assertSame('rejected', $report->status);
        $this->assertSame(
            'Bukan kewenangan desa, sudah diteruskan ke kecamatan.',
            $report->admin_note
        );
    }

    public function test_update_status_rejects_invalid_transition(): void
    {
        $tenant = $this->createTenant();
        $reporter = $this->createWarga($tenant);
        $report = $this->service()->create($tenant, $reporter, $this->reportData());

        $this->expectException(InvalidStatusTransitionException::class);

        try {
            // pending -> resolved is not a valid transition.
            $this->service()->updateStatus($report, 'resolved');
        } finally {
            // Status must remain unchanged on failure (Requirement 7.2).
            $report->refresh();
            $this->assertSame('pending', $report->status);
        }
    }

    public function test_update_status_rejects_transition_from_resolved(): void
    {
        $tenant = $this->createTenant();
        $reporter = $this->createWarga($tenant);
        $report = $this->service()->create($tenant, $reporter, $this->reportData());

        $this->service()->updateStatus($report, 'in_progress');
        $report->refresh();
        $this->service()->updateStatus($report, 'resolved');
        $report->refresh();

        $this->expectException(InvalidStatusTransitionException::class);
        $this->service()->updateStatus($report, 'pending');
    }

    public function test_rejected_can_be_reopened_to_pending(): void
    {
        $tenant = $this->createTenant();
        $reporter = $this->createWarga($tenant);
        $report = $this->service()->create($tenant, $reporter, $this->reportData());

        $this->service()->updateStatus($report, 'rejected');
        $report->refresh();
        $this->service()->updateStatus($report, 'pending');

        $report->refresh();
        $this->assertSame('pending', $report->status);
    }
}
