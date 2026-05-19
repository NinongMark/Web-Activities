<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApiRateLimitHit extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'ip_address',
        'endpoint',
        'limit',
        'remaining',
        'status',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];
}
