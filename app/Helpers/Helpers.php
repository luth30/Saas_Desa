<?php

if (! function_exists('currentTenant')) {
    function currentTenant(): ?\App\Models\Tenant
    {
        if (! app()->bound('currentTenant')) {
            return null;
        }

        return app('currentTenant');
    }
}