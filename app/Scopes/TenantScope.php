<?php

namespace App\Scopes;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    /**
     * Apply the tenant scope to a given Eloquent query builder.
     *
     * Adds WHERE tenant_id = ? clause when a tenant context is active.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $tenant = app()->bound('currentTenant') ? app('currentTenant') : null;

        if ($tenant instanceof Tenant) {
            $builder->where($model->getTable() . '.tenant_id', $tenant->id);
        }
    }
}
