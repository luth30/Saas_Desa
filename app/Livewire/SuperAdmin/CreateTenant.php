<?php

namespace App\Livewire\SuperAdmin;

use App\Contracts\Services\TenantServiceInterface;
use App\Models\User;
use App\Services\AuthService;
use App\Services\FeatureFlagService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Tenant Desa creation form (Requirement 14.2, 14.3).
 *
 * Captures core tenant data plus the email + name + password of the initial
 * `admin_desa` user. The whole submission runs in a single DB transaction so
 * an admin user is never created without its tenant (and vice versa).
 */
#[Layout('layouts.super-admin', [
    'title' => 'Tambah Desa',
    'breadcrumb' => 'Tambah Desa',
    'subtitle' => 'Onboarding tenant baru',
    'breadcrumbIcon' => 'add_business',
])]
class CreateTenant extends Component
{
    public string $name = '';

    public string $slug = '';

    public string $domain = '';

    public ?string $primary_color = '#10b981';

    public ?string $secondary_color = '#059669';

    public ?string $kabupaten = null;

    public ?string $provinsi = null;

    public string $subscription_plan = FeatureFlagService::PLAN_FREE;

    public string $admin_name = '';

    public string $admin_email = '';

    public string $admin_password = '';

    /**
     * Validation mirrors `StoreTenantRequest` for tenant fields and adds the
     * three admin-user fields. Slug + domain uniqueness is enforced at the
     * database level via the `unique:tenants,...` rules.
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'alpha_dash', 'max:100', 'unique:tenants,slug'],
            'domain' => [
                'required',
                'string',
                'max:255',
                'regex:/^(?=.{1,253}$)([a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z]{2,63}$/',
                'unique:tenants,domain',
            ],
            'primary_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'kabupaten' => ['nullable', 'string', 'max:255'],
            'provinsi' => ['nullable', 'string', 'max:255'],
            'subscription_plan' => ['required', 'string', 'in:free,starter,enterprise'],

            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:8', 'max:255'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Nama desa wajib diisi.',
            'slug.required' => 'Slug wajib diisi.',
            'slug.alpha_dash' => 'Slug hanya boleh berisi huruf, angka, dan tanda hubung.',
            'slug.unique' => 'Slug ini sudah digunakan oleh desa lain.',
            'domain.required' => 'Domain wajib diisi.',
            'domain.regex' => 'Format domain tidak valid.',
            'domain.unique' => 'Domain ini sudah terdaftar.',
            'primary_color.regex' => 'Warna utama harus berupa kode hex valid (contoh #10b981).',
            'secondary_color.regex' => 'Warna sekunder harus berupa kode hex valid (contoh #059669).',
            'subscription_plan.in' => 'Paket langganan harus salah satu dari: free, starter, enterprise.',
            'admin_name.required' => 'Nama admin desa wajib diisi.',
            'admin_email.required' => 'Email admin desa wajib diisi.',
            'admin_email.unique' => 'Email ini sudah digunakan oleh pengguna lain.',
            'admin_password.required' => 'Password admin desa wajib diisi.',
            'admin_password.min' => 'Password minimal 8 karakter.',
        ];
    }

    /**
     * Persist the tenant and seed its first admin_desa user. Both writes
     * happen inside a single transaction; if the user write fails, the
     * tenant insert is rolled back, leaving the platform consistent.
     */
    public function submit(TenantServiceInterface $tenantService)
    {
        $data = $this->validate();

        $tenant = DB::transaction(function () use ($data, $tenantService) {
            $tenant = $tenantService->create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'domain' => $data['domain'],
                'primary_color' => $data['primary_color'] ?? null,
                'secondary_color' => $data['secondary_color'] ?? null,
                'kabupaten' => $data['kabupaten'] ?? null,
                'provinsi' => $data['provinsi'] ?? null,
                'subscription_plan' => $data['subscription_plan'],
                'is_active' => true,
            ]);

            User::create([
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => Hash::make($data['admin_password']),
                'role' => AuthService::ROLE_ADMIN_DESA,
                'tenant_id' => $tenant->id,
                'is_active' => true,
            ]);

            return $tenant;
        });

        session()->flash('status', "Desa {$tenant->name} berhasil ditambahkan.");

        return $this->redirect(route('super-admin.tenants.show', $tenant), navigate: true);
    }

    public function render()
    {
        return view('livewire.super-admin.create-tenant');
    }
}
