<?php

namespace App\Services;

use App\Contracts\Services\AuthServiceInterface;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class AuthService implements AuthServiceInterface
{
    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN_DESA = 'admin_desa';
    public const ROLE_WARGA = 'warga';

    /**
     * Permissions per role. Super admin uses the wildcard '*' to grant all
     * permissions. Admin_desa permissions are tenant-scoped (the user's
     * tenant_id must match the target tenant).
     */
    public const ROLE_PERMISSIONS = [
        self::ROLE_SUPER_ADMIN => ['*'],
        self::ROLE_ADMIN_DESA => [
            'manage_news',
            'manage_gallery',
            'manage_reports',
            'manage_budget',
            'manage_umkm',
            'manage_facilities',
            'manage_map_markers',
            'manage_statistics',
            'manage_chatbot_faqs',
            'manage_branding',
            'view_tenant_users',
        ],
        self::ROLE_WARGA => [
            'submit_report',
            'use_chatbot',
            'view_published_content',
        ],
    ];

    /**
     * Attempt to authenticate using Laravel's session guard. Inactive users
     * (is_active = false) are rejected even when credentials are valid.
     */
    public function authenticate(array $credentials): ?User
    {
        $email = $credentials['email'] ?? null;
        $password = $credentials['password'] ?? null;

        if (empty($email) || empty($password)) {
            return null;
        }

        $attempted = Auth::attempt([
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);

        if (! $attempted) {
            return null;
        }

        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    public function isSuperAdmin(User $user): bool
    {
        return $user->role === self::ROLE_SUPER_ADMIN;
    }

    /**
     * Assign a role to the user. Super_admin role clears tenant_id;
     * admin_desa and warga require a tenant.
     */
    public function assignRole(User $user, string $role, ?Tenant $tenant = null): void
    {
        if (! array_key_exists($role, self::ROLE_PERMISSIONS)) {
            throw new \InvalidArgumentException("Unknown role: {$role}");
        }

        $user->role = $role;

        if ($role === self::ROLE_SUPER_ADMIN) {
            $user->tenant_id = null;
        } else {
            if ($tenant === null) {
                throw new \InvalidArgumentException(
                    "Tenant is required when assigning role: {$role}"
                );
            }

            $user->tenant_id = $tenant->id;
        }

        $user->save();
    }

    /**
     * Check if the user has the given permission. Super_admin always passes.
     * Admin_desa permissions are tenant-scoped: the user's tenant_id must
     * match the provided tenant when the action targets a specific tenant.
     */
    public function hasPermission(User $user, string $permission, ?Tenant $tenant = null): bool
    {
        $role = $user->role;

        if (! array_key_exists($role, self::ROLE_PERMISSIONS)) {
            return false;
        }

        $allowed = self::ROLE_PERMISSIONS[$role];

        // Super admin: wildcard
        if (in_array('*', $allowed, true)) {
            return true;
        }

        if (! in_array($permission, $allowed, true)) {
            return false;
        }

        // Admin_desa actions must target the user's own tenant when a tenant
        // is specified.
        if ($role === self::ROLE_ADMIN_DESA && $tenant !== null) {
            return $user->tenant_id === $tenant->id;
        }

        return true;
    }

    /**
     * @return Collection<int, User>
     */
    public function getTenantUsers(Tenant $tenant): Collection
    {
        return User::where('tenant_id', $tenant->id)->get();
    }
}
