<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AIUsageLog extends Model
{
    use HasFactory;

    protected $table = 'ai_usage_logs';

    public $timestamps = false;

    protected $fillable = [
        'feature',
        'provider',
        'tokens_used',
        'cost_estimate',
        'success',
        'error_message',
        'created_at',
    ];

    protected $casts = [
        'tokens_used' => 'integer',
        'cost_estimate' => 'decimal:6',
        'success' => 'boolean',
        'created_at' => 'datetime',
    ];
}