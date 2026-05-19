<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BackupMonitoring extends Model
{
    use HasFactory;

    protected $fillable = [
        'status',
        'started_at',
        'completed_at',
        'duration_seconds',
        'file_path',
        'notes',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'duration_seconds' => 'integer',
    ];
}
