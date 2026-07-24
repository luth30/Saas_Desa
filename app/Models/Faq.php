<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'question',
        'answer',
        'category',
        'keywords',
        'hit_count',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'hit_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // Scopes

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    public function scopePopular(Builder $query): Builder
    {
        return $query->orderByDesc('hit_count');
    }
}
