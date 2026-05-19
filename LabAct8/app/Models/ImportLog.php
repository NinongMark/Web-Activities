<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'filename',
        'format',
        'rows_processed',
        'rows_failed',
        'status',
        'progress',
        'failure_report_path',
        'started_at',
        'completed_at',
        'duplicate_mode',
    ];

    protected $casts = [
        'rows_processed' => 'integer',
        'rows_failed' => 'integer',
        'progress' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

