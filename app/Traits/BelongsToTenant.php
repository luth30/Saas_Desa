<?php

namespace App\Traits;

use App\Models\Tenant;
use App\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    /**
     * Boot the BelongsToTenant trait.
     *
     * Registers the TenantScope global scope and auto-assigns tenant_id on creation.
     */
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function ($model) {
            if ($model->tenant_id) {
                return;
            }

            $tenant = app()->bound('currentTenant') ? app('currentTenant') : null;

            if ($tenant instanceof Tenant) {
                $model->tenant_id = $tenant->id;
            } else {
                throw new \RuntimeException(
                    'Cannot create ' . class_basename($model) . ' without a tenant context. '
                    . 'Either set an active tenant or provide an explicit tenant_id.'
                );
            }
        });
    }

    /**
     * Remove the tenant scope from the query, allowing cross-tenant access.
     *
     * Useful for super admin operations that need to query across all tenants.
     */
    public static function withoutTenantScope(): Builder
    {
        return static::withoutGlobalScope(TenantScope::class);
    }

    /**
     * Define the relationship to the Tenant model.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
