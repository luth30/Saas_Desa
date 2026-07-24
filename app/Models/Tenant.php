<?php

namespace App\Models;

use App\Contracts\Services\FeatureFlagServiceInterface;
use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'domain',
        'logo',
        'primary_color',
        'secondary_color',
        'hero_title',
        'hero_video',
        'is_active',
        'phone',
        'email',
        'address',
        'kecamatan',
        'kabupaten',
        'provinsi',
        'latitude',
        'longitude',
        'navbar_config',
        'features_enabled',
        'subscription_plan',
        'subscription_expires_at',
        'storage_used_bytes',
        'storage_calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'navbar_config' => 'array',
            'features_enabled' => 'array',
            'subscription_expires_at' => 'datetime',
            'storage_used_bytes' => 'integer',
            'storage_calculated_at' => 'datetime',
        ];
    }

    /**
     * Determine whether the given feature is enabled on this tenant. Delegates
     * to the FeatureFlagService so the same logic is applied wherever the
     * check is invoked (controllers, middleware, Blade, jobs).
     */
    public function hasFeature(string $feature): bool
    {
        return app(FeatureFlagServiceInterface::class)->isEnabled($this, $feature);
    }
}
