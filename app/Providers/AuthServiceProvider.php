<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register Laravel Gates derived from AuthService::ROLE_PERMISSIONS.
     *
     * For every distinct permission that appears in any role's permission
     * list (excluding the wildcard '*'), register a gate with the same name.
     * The gate delegates to AuthService::hasPermission(), passing the current
     * tenant when one has been bound to the container by IdentifyTenant.
     *
     * This satisfies Requirements 3.1, 3.2, 3.3, 3.4, 3.5, 3.8.
     */
    public function boot(): void
    {
        $authService = $this->app->make(AuthService::class);

        foreach ($this->collectPermissions() as $permission) {
            Gate::define($permission, function (User $user) use ($authService, $permission) {
                $tenant = $this->app->bound('currentTenant')
                    ? $this->app->make('currentTenant')
                    : null;

                return $authService->hasPermission($user, $permission, $tenant);
            });
        }
    }

    /**
     * Collect every unique permission across all roles, excluding the
     * super_admin wildcard '*'.
     *
     * @return array<int, string>
     */
    private function collectPermissions(): array
    {
        $permissions = [];

        foreach (AuthService::ROLE_PERMISSIONS as $rolePermissions) {
            foreach ($rolePermissions as $permission) {
                if ($permission === '*') {
                    continue;
                }

                $permissions[$permission] = true;
            }
        }

        return array_keys($permissions);
    }
}
