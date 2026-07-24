<?php

namespace Tests\Feature\Requests;

use App\Http\Requests\StoreMapMarkerRequest;
use App\Http\Requests\StoreNewsRequest;
use App\Http\Requests\StoreReportRequest;
use App\Http\Requests\StoreTenantRequest;
use App\Http\Requests\StoreUmkmRequest;
use App\Http\Requests\StoreUserRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class FormRequestsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Run a Form Request's validation rules against the supplied payload as if
     * the request had arrived over HTTP. Files are passed through the request
     * factory so file rules (mimes, max size) operate on real UploadedFile
     * instances.
     *
     * @return array{valid: bool, errors: array<string, array<int, string>>}
     */
    private function validate(string $requestClass, array $data, array $files = []): array
    {
        /** @var FormRequest $request */
        $request = $requestClass::create('/', 'POST', $data, [], $files);
        $request->setContainer($this->app);

        $validator = Validator::make(
            $request->all(),
            $request->rules(),
            method_exists($request, 'messages') ? $request->messages() : []
        );

        return [
            'valid' => ! $validator->fails(),
            'errors' => $validator->errors()->toArray(),
        ];
    }

    // --- StoreTenantRequest ---------------------------------------------

    public function test_store_tenant_request_accepts_valid_domain(): void
    {
        $result = $this->validate(StoreTenantRequest::class, [
            'name' => 'Desa Sukamaju',
            'slug' => 'desa-sukamaju',
            'domain' => 'desa-sukamaju.smartvillage.id',
            'primary_color' => '#10b981',
            'secondary_color' => '#059669',
        ]);

        $this->assertTrue($result['valid'], 'Expected a valid tenant payload to pass: '.json_encode($result['errors']));
    }

    public function test_store_tenant_request_rejects_malformed_domain(): void
    {
        $result = $this->validate(StoreTenantRequest::class, [
            'name' => 'Desa Sukamaju',
            'slug' => 'desa-sukamaju',
            'domain' => 'not a domain!!',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('domain', $result['errors']);
    }

    public function test_store_tenant_request_rejects_invalid_hex_color(): void
    {
        $result = $this->validate(StoreTenantRequest::class, [
            'name' => 'Desa Sukamaju',
            'slug' => 'desa-sukamaju',
            'domain' => 'desa-sukamaju.id',
            'primary_color' => 'green',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('primary_color', $result['errors']);
    }

    // --- StoreUserRequest ----------------------------------------------

    public function test_store_user_request_rejects_unknown_role(): void
    {
        $result = $this->validate(StoreUserRequest::class, [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => 'secret-password',
            'role' => 'mayor',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('role', $result['errors']);
    }

    public function test_store_user_request_rejects_nik_with_wrong_length(): void
    {
        $result = $this->validate(StoreUserRequest::class, [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => 'secret-password',
            'role' => 'warga',
            'tenant_id' => 1,
            'nik' => '12345',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('nik', $result['errors']);
    }

    // --- StoreReportRequest --------------------------------------------

    public function test_store_report_request_rejects_more_than_five_photos(): void
    {
        $files = [
            'photos' => array_fill(0, 6, UploadedFile::fake()->image('photo.jpg', 100, 100)),
        ];

        $result = $this->validate(StoreReportRequest::class, [
            'title' => 'Jalan Rusak',
            'description' => 'Jalan utama berlubang.',
            'category' => 'infrastruktur',
        ], $files);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('photos', $result['errors']);
    }

    public function test_store_report_request_rejects_photo_larger_than_five_megabytes(): void
    {
        // UploadedFile sizes are expressed in kilobytes; 6144 = 6MB.
        $files = [
            'photos' => [UploadedFile::fake()->create('big.jpg', 6144, 'image/jpeg')],
        ];

        $result = $this->validate(StoreReportRequest::class, [
            'title' => 'Jalan Rusak',
            'description' => 'Jalan utama berlubang.',
            'category' => 'infrastruktur',
        ], $files);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('photos.0', $result['errors']);
    }

    public function test_store_report_request_rejects_photo_with_wrong_mime(): void
    {
        $files = [
            'photos' => [UploadedFile::fake()->create('document.pdf', 100, 'application/pdf')],
        ];

        $result = $this->validate(StoreReportRequest::class, [
            'title' => 'Jalan Rusak',
            'description' => 'Jalan utama berlubang.',
            'category' => 'infrastruktur',
        ], $files);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('photos.0', $result['errors']);
    }

    // --- StoreMapMarkerRequest -----------------------------------------

    public function test_store_map_marker_request_rejects_out_of_range_latitude(): void
    {
        $result = $this->validate(StoreMapMarkerRequest::class, [
            'name' => 'Kantor Desa',
            'category' => 'fasilitas',
            'latitude' => 95.0,
            'longitude' => 117.0,
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('latitude', $result['errors']);
    }

    public function test_store_map_marker_request_rejects_out_of_range_longitude(): void
    {
        $result = $this->validate(StoreMapMarkerRequest::class, [
            'name' => 'Kantor Desa',
            'category' => 'fasilitas',
            'latitude' => -1.0,
            'longitude' => 200.0,
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('longitude', $result['errors']);
    }

    // --- StoreUmkmRequest ----------------------------------------------

    public function test_store_umkm_request_rejects_empty_phone(): void
    {
        $result = $this->validate(StoreUmkmRequest::class, [
            'name' => 'Toko Kue Bu Sari',
            'owner_name' => 'Sari',
            'phone' => '',
            'category' => 'makanan',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('phone', $result['errors']);
    }

    // --- StoreNewsRequest ----------------------------------------------

    public function test_store_news_request_rejects_empty_title(): void
    {
        $result = $this->validate(StoreNewsRequest::class, [
            'title' => '',
            'content' => 'Konten berita',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('title', $result['errors']);
    }
}
