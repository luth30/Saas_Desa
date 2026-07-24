<?php

namespace App\Contracts\Services;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Collection;

interface AuthServiceInterface
{
    /**
     * Attempt to authenticate a user with the given credentials.
     *
     * @param  array{email: string, password: string}  $credentials
     */
    public function authenticate(array $credentials): ?User;

    /**
     * Assign a role to a user, optionally scoping them to a tenant.
     */
    public function assignRole(User $user, string $role, ?Tenant $tenant = null): void;

    /**
     * Check whether the given user has the specified permission, optionally
     * scoped to a tenant.
     */
    public function hasPermission(User $user, string $permission, ?Tenant $tenant = null): bool;

    /**
     * Get all users belonging to a tenant.
     *
     * @return Collection<int, User>
     */
    public function getTenantUsers(Tenant $tenant): Collection;

    /**
     * Determine whether the given user is a super admin.
     */
    public function isSuperAdmin(User $user): bool;
}
