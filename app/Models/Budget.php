<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Budget extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'year',
        'total_income',
        'total_expense',
        'income_breakdown',
        'expense_breakdown',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'total_income' => 'decimal:2',
            'total_expense' => 'decimal:2',
            'income_breakdown' => 'array',
            'expense_breakdown' => 'array',
            'is_published' => 'boolean',
        ];
    }

    // Relationships

    public function programs(): HasMany
    {
        return $this->hasMany(BudgetProgram::class);
    }

    // Scopes

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeForYear(Builder $query, int $year): Builder
    {
        return $query->where('year', $year);
    }
}
