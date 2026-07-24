<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportPhoto extends Model
{
    protected $fillable = [
        'report_id',
        'path',
        'filename',
        'size',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    // Relationships

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}
