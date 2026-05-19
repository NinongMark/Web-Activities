<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExportLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'format',
        'filename',
        'filters',
        'status',
        'progress',
        'download_path',
        'rows_exported',
        'started_at',
        'completed_at',
        'columns',
    ];

    protected $casts = [
        'filters' => 'array',
        'columns' => 'array',
        'progress' => 'integer',
        'rows_exported' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

