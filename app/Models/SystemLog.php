<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemLog extends Model
{
    /**
     * Indicates if the model should be timestamped.
     * The system_logs table only has created_at, no updated_at.
     */
    public $timestamps = false;

    protected $fillable = [
        'level',
        'tenant_id',
        'user_id',
        'action',
        'message',
        'context',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'created_at' => 'datetime',
        ];
    }

    // Relationships

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes

    public function scopeByLevel(Builder $query, string $level): Builder
    {
        return $query->where('level', $level);
    }

    public function scopeCritical(Builder $query): Builder
    {
        return $query->where('level', 'critical');
    }

    public function scopeError(Builder $query): Builder
    {
        return $query->where('level', 'error');
    }

    public function scopeWarning(Builder $query): Builder
    {
        return $query->where('level', 'warning');
    }

    public function scopeByAction(Builder $query, string $action): Builder
    {
        return $query->where('action', $action);
    }

    public function scopeForTenant(Builder $query, int $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeRecent(Builder $query): Builder
    {
        return $query->orderByDesc('created_at');
    }
}
