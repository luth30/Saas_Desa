<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Broadcast extends Model
{
    protected $fillable = [
        'sender_id',
        'title',
        'content',
        'target_type',
        'target_filter',
        'status',
        'scheduled_at',
        'sent_at',
        'attachments',
        'reach_count',
        'read_count',
    ];

    protected function casts(): array
    {
        return [
            'target_filter' => 'array',
            'attachments' => 'array',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
            'reach_count' => 'integer',
            'read_count' => 'integer',
        ];
    }

    // Relationships

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    // Scopes

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', 'scheduled');
    }

    public function scopeSent(Builder $query): Builder
    {
        return $query->where('status', 'sent');
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeReadyToSend(Builder $query): Builder
    {
        return $query->where('status', 'scheduled')
            ->where('scheduled_at', '<=', now());
    }
}
