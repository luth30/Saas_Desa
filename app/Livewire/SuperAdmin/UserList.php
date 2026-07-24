<?php

namespace App\Livewire\SuperAdmin;

use App\Http\Requests\StoreUserRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use App\Services\SystemLogger;
use App\Traits\StandardPagination;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Super Admin: Manajemen User (Requirements 18.1–18.5).
 *
 * Renders a paginated list of every user across every tenant with:
 *  - filters by role and tenant (URL-bound query params, Requirement 18.2)
 *  - create-user modal that delegates validation to StoreUserRequest
 *    (Requirement 18.3 — super_admin must have null tenant_id, admin_desa
 *    and warga must have a tenant)
 *  - deactivate action that flips `is_active` to false and immediately
 *    invalidates active sessions (Requirement 18.4)
 *  - password reset trigger that emails a Laravel reset link (Requirement
 *    18.5)
 *
 * Cross-tenant queries are intentional here: this is the platform-wide
 * surface, not a tenant-scoped one. None of the listed models use
 * BelongsToTenant — User does not — so no `withoutTenantScope()` is
 * needed.
 */
#[Layout('layouts.super-admin', [
    'breadcrumb' => 'Manajemen User',
    'breadcrumbIcon' => 'group',
    'subtitle' => 'Kelola seluruh pengguna platform DesaEtam',
    'title' => 'Manajemen User',
])]
class UserList extends Component
{
    use WithPagination, StandardPagination;

    /**
     * Tailwind pagination theme matches the rest of the console.
     */
    protected string $paginationTheme = 'tailwind';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'role')]
    public string $roleFilter = '';

    #[Url(as: 'tenant')]
    public string $tenantFilter = '';

    /**
     * Toggles the "Tambah User" modal.
     */
    public bool $showCreate = false;

    /**
     * Form payload for new user creation. Mirrors StoreUserRequest fields
     * (the few we expose in the UI). Stored as an array so the modal can
     * use wire:model.live="form.role" etc.
     *
     * @var array<string, mixed>
     */
    public array $form = [
        'name' => '',
        'email' => '',
        'password' => '',
        'role' => AuthService::ROLE_WARGA,
        'tenant_id' => null,
        'nik' => '',
    ];

    /**
     * Reset pagination whenever a filter or search changes so we don't
     * land on a now-empty page (Livewire 3 idiom).
     */
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatingTenantFilter(): void
    {
        $this->resetPage();
    }

    /**
     * When the role flips to/from super_admin, normalise tenant_id so the
     * StoreUserRequest's prohibitedIf rule can never trip on stale state.
     */
    public function updatedFormRole(string $value): void
    {
        if ($value === AuthService::ROLE_SUPER_ADMIN) {
            $this->form['tenant_id'] = null;
        }
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->form = [
            'name' => '',
            'email' => '',
            'password' => '',
            'role' => AuthService::ROLE_WARGA,
            'tenant_id' => null,
            'nik' => '',
        ];
        $this->showCreate = true;
    }

    public function closeCreate(): void
    {
        $this->showCreate = false;
    }

    /**
     * Create a new user. We build the validator from StoreUserRequest's
     * rules so the role/tenant interplay (super_admin must have null
     * tenant, admin_desa/warga must have a tenant) stays in one place
     * (Requirement 18.3, 25.2).
     */
    public function createUser(): void
    {
        // Coerce empty UI string → null so prohibitedIf for super_admin
        // works correctly, and so the integer cast on tenant_id doesn't
        // turn an empty string into 0.
        if ($this->form['tenant_id'] === '' || $this->form['tenant_id'] === '0') {
            $this->form['tenant_id'] = null;
        }
        if ($this->form['nik'] === '') {
            $this->form['nik'] = null;
        }

        // Build a real StoreUserRequest from the modal payload so its
        // role/tenant conditional rules (Rule::requiredIf,
        // Rule::prohibitedIf) operate against the actual submitted data.
        $request = StoreUserRequest::create('/', 'POST', $this->form);
        $request->setContainer(app());

        $exposed = ['name', 'email', 'password', 'role', 'tenant_id', 'nik'];
        $rules = array_intersect_key($request->rules(), array_flip($exposed));
        $messages = array_intersect_key(
            $request->messages(),
            // messages() keys are dot-paths (e.g. "tenant_id.required");
            // keep any whose top-level field is exposed.
            collect($request->messages())
                ->mapWithKeys(fn ($_, $key) => [$key => str($key)->before('.')->value()])
                ->filter(fn ($field) => in_array($field, $exposed, true))
                ->all(),
        );

        // Re-namespace rules + messages under the "form.*" prefix because
        // the Livewire component holds the payload on $this->form.
        $prefixedRules = collect($rules)
            ->mapWithKeys(fn ($rule, $key) => ["form.$key" => $rule])
            ->all();
        $prefixedMessages = collect($messages)
            ->mapWithKeys(fn ($msg, $key) => ["form.$key" => $msg])
            ->all();

        $data = $this->validate($prefixedRules, $prefixedMessages)['form'];

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'tenant_id' => $data['tenant_id'] ?? null,
            'nik' => $data['nik'] ?? null,
            'is_active' => true,
        ]);

        SystemLogger::record(
            level: 'info',
            action: 'user.created',
            message: "Super admin membuat user {$user->email} dengan role {$user->role}.",
            context: [
                'user_id' => $user->id,
                'role' => $user->role,
                'tenant_id' => $user->tenant_id,
            ],
            tenantId: $user->tenant_id,
            userId: auth()->id(),
        );

        $this->showCreate = false;
        $this->resetPage();
        session()->flash('user-list-flash', "User {$user->name} berhasil dibuat.");
    }

    /**
     * Deactivate a user and immediately invalidate any active sessions
     * (Requirement 18.4). Sessions are stored in the `sessions` table by
     * default; deleting them logs the user out everywhere on next request.
     */
    public function deactivateUser(int $id): void
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            session()->flash('user-list-error', 'Anda tidak dapat menonaktifkan akun sendiri.');

            return;
        }

        $user->is_active = false;
        $user->save();

        // Hard-delete any session rows for this user. Works for the
        // database session driver (the platform default per .env). For
        // other drivers this is a no-op — Auth::logoutOtherDevices isn't
        // appropriate here because it requires the target user's
        // password.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        SystemLogger::record(
            level: 'info',
            action: 'user.deactivated',
            message: "Super admin menonaktifkan user {$user->email}.",
            context: [
                'user_id' => $user->id,
                'tenant_id' => $user->tenant_id,
            ],
            tenantId: $user->tenant_id,
            userId: auth()->id(),
        );

        session()->flash('user-list-flash', "User {$user->name} dinonaktifkan dan sesi aktifnya diakhiri.");
    }

    /**
     * Trigger a password reset email for a user (Requirement 18.5).
     * Laravel's broker handles token generation, throttling, and mail.
     */
    public function sendPasswordReset(int $id): void
    {
        $user = User::findOrFail($id);

        $status = Password::sendResetLink(['email' => $user->email]);

        SystemLogger::record(
            level: 'info',
            action: 'user.password_reset.sent',
            message: "Super admin memicu reset password untuk {$user->email}.",
            context: [
                'user_id' => $user->id,
                'tenant_id' => $user->tenant_id,
                'broker_status' => $status,
            ],
            tenantId: $user->tenant_id,
            userId: auth()->id(),
        );

        session()->flash(
            'user-list-flash',
            $status === Password::RESET_LINK_SENT
                ? "Email reset password telah dikirim ke {$user->email}."
                : "Permintaan reset password tidak dapat diproses ({$status}).",
        );
    }

    /**
     * Build the cross-tenant user query with active filters applied. All
     * filters short-circuit when their input is empty so the URL stays
     * clean and the database does not see redundant clauses.
     *
     * @return Builder<User>
     */
    private function query(): Builder
    {
        $query = User::query()->with('tenant')->orderBy('created_at', 'desc');

        if ($this->roleFilter !== '' && in_array($this->roleFilter, [
            AuthService::ROLE_SUPER_ADMIN,
            AuthService::ROLE_ADMIN_DESA,
            AuthService::ROLE_WARGA,
        ], true)) {
            $query->where('role', $this->roleFilter);
        }

        if ($this->tenantFilter !== '') {
            if ($this->tenantFilter === 'platform') {
                // "Platform" pseudo-tenant = users with no tenant_id
                // (super_admin per Requirement 18.1).
                $query->whereNull('tenant_id');
            } else {
                $query->where('tenant_id', (int) $this->tenantFilter);
            }
        }

        if ($this->search !== '') {
            $term = '%' . str_replace(['%', '_'], ['\%', '\_'], $this->search) . '%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        return $query;
    }

    public function render(): View
    {
        return view('livewire.super-admin.user-list', [
            'users' => $this->query()->paginate($this->perPage),
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name']),
            'roles' => [
                AuthService::ROLE_SUPER_ADMIN => 'Super Admin',
                AuthService::ROLE_ADMIN_DESA => 'Admin Desa',
                AuthService::ROLE_WARGA => 'Warga',
            ],
        ]);
    }
}
