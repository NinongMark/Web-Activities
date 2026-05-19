<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduledTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'command',
        'description',
        'status',
        'ran_at',
        'output',
    ];

    protected $casts = [
        'ran_at' => 'datetime',
    ];
}
