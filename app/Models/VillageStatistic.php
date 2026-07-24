<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VillageStatistic extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'total_population',
        'total_families',
        'total_rt',
        'total_rw',
        'total_umkm',
        'population_by_gender',
        'population_by_age',
        'population_by_education',
        'population_by_occupation',
        'year',
    ];

    protected function casts(): array
    {
        return [
            'total_population' => 'integer',
            'total_families' => 'integer',
            'total_rt' => 'integer',
            'total_rw' => 'integer',
            'total_umkm' => 'integer',
            'population_by_gender' => 'array',
            'population_by_age' => 'array',
            'population_by_education' => 'array',
            'population_by_occupation' => 'array',
            'year' => 'integer',
        ];
    }

    // Scopes

    public function scopeForYear(Builder $query, int $year): Builder
    {
        return $query->where('year', $year);
    }

    public function scopeLatestYear(Builder $query): Builder
    {
        return $query->orderByDesc('year');
    }
}
