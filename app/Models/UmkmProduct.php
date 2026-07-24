<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UmkmProduct extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'umkm_id',
        'tenant_id',
        'name',
        'description',
        'price',
        'image',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_available' => 'boolean',
        ];
    }

    // Relationships

    public function umkm(): BelongsTo
    {
        return $this->belongsTo(Umkm::class);
    }

    // Scopes

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }
}
