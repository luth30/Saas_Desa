<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetProgram extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'budget_id',
        'tenant_id',
        'name',
        'description',
        'allocated_amount',
        'spent_amount',
        'progress_percentage',
        'status',
        'start_date',
        'end_date',
    ];

    protected function casts(): array
    {
        return [
            'allocated_amount' => 'decimal:2',
            'spent_amount' => 'decimal:2',
            'progress_percentage' => 'float',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    // Relationships

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    // Scopes

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopePlanned(Builder $query): Builder
    {
        return $query->where('status', 'planned');
    }

    public function scopeInProgress(Builder $query): Builder
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }
}
