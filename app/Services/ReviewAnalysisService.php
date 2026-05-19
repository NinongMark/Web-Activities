<?php

namespace App\Services;

use App\Models\Review;
use App\Models\AIReviewAnalysis;
use Exception;

class ReviewAnalysisService
{
    protected $aiService;

    public function __construct(AIServiceManager $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Analyze a review using AI
     */
    public function analyzeReview(Review $review): AIReviewAnalysis
    {
        $prompt = $this->buildAnalysisPrompt($review);

        try {
            $aiResponse = $this->aiService->generateWithFallback($prompt, 'review_analysis');
            $analysis = $this->parseAIResponse($aiResponse['content']);

            return AIReviewAnalysis::create([
                'review_id' => $review->id,
                'sentiment' => $analysis['sentiment'],
                'sentiment_score' => $analysis['sentiment_score'],
                'summary' => $analysis['summary'],
                'keywords' => $analysis['keywords'],
                'confidence' => $analysis['confidence'],
                'ai_provider' => $aiResponse['provider'],
                'needs_moderation' => $analysis['needs_moderation'],
                'moderation_reason' => $analysis['moderation_reason'],
            ]);
        } catch (Exception $e) {
            throw new Exception('Failed to analyze review: ' . $e->getMessage());
        }
    }

    /**
     * Build the AI prompt
     */
    protected function buildAnalysisPrompt(Review $review): string
    {
        return <<<PROMPT
Analyze this book review and provide a JSON response with the following structure:

{
  "sentiment": "positive|negative|neutral",
  "sentiment_score": -1.00 to 1.00 (numeric),
  "summary": "brief one-sentence summary",
  "keywords": ["keyword1", "keyword2", "keyword3"],
  "confidence": 0.00 to 1.00 (how confident you are),
  "needs_moderation": true|false (if review contains spam, abuse, or inappropriate content),
  "moderation_reason": "reason for flagging or null"
}

Review text:
"{$review->comment}"

Rating given: {$review->rating}/5 stars

Respond with ONLY valid JSON, no additional text.
PROMPT;
    }

    /**
     * Parse AI response into structured data
     */
    protected function parseAIResponse(string $response): array
    {
        // Clean response (remove markdown code blocks if present)
        $response = trim($response);
        $response = preg_replace('/^```json\s*|\s*```$/m', '', $response);

        $data = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON response from AI: ' . json_last_error_msg());
        }

        return [
            'sentiment' => $data['sentiment'] ?? 'neutral',
            'sentiment_score' => (float)($data['sentiment_score'] ?? 0),
            'summary' => $data['summary'] ?? 'No summary available',
            'keywords' => $data['keywords'] ?? [],
            'confidence' => (float)($data['confidence'] ?? 0),
            'needs_moderation' => (bool)($data['needs_moderation'] ?? false),
            'moderation_reason' => $data['moderation_reason'] ?? null,
        ];
    }

    /**
     * Get sentiment statistics for a book
     */
    public function getBookSentimentStats(int $bookId): array
    {
        $analyses = AIReviewAnalysis::whereHas('review', function ($query) use ($bookId) {
            $query->where('book_id', $bookId);
        })->get();

        return [
            'total_reviews' => $analyses->count(),
            'positive' => $analyses->where('sentiment', 'positive')->count(),
            'negative' => $analyses->where('sentiment', 'negative')->count(),
            'neutral' => $analyses->where('sentiment', 'neutral')->count(),
            'average_score' => $analyses->avg('sentiment_score'),
        ];
    }
}