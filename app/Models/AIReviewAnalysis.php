<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AIReviewAnalysis extends Model
{
    use HasFactory;

    protected $table = 'ai_review_analyses';

    protected $fillable = [
        'review_id',
        'sentiment',
        'sentiment_score',
        'summary',
        'keywords',
        'confidence',
        'ai_provider',
        'needs_moderation',
        'moderation_reason',
    ];

    protected $casts = [
        'sentiment_score' => 'decimal:2',
        'confidence' => 'decimal:2',
        'keywords' => 'array',
        'needs_moderation' => 'boolean',
    ];

    // Relationship
    public function review()
    {
        return $this->belongsTo(Review::class);
    }
}