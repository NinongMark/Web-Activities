<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Book;
use App\Services\ReviewAnalysisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AIReviewController extends Controller
{
    protected $reviewAnalysisService;

    public function __construct(ReviewAnalysisService $reviewAnalysisService)
    {
        $this->reviewAnalysisService = $reviewAnalysisService;
    }

    /**
     * Analyze a single review
     */
    public function analyzeReview(Review $review)
    {
        try {
            // Check if already analyzed
            if ($review->aiAnalysis) {
                return response()->json([
                    'success' => true,
                    'message' => 'Review already analyzed',
                    'analysis' => $review->aiAnalysis,
                ]);
            }

            // Analyze the review
            $analysis = $this->reviewAnalysisService->analyzeReview($review);

            return response()->json([
                'success' => true,
                'message' => 'Review analyzed successfully',
                'analysis' => $analysis,
            ]);
        } catch (\Exception $e) {
            Log::error('Review analysis failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to analyze review: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show sentiment dashboard for a book
     */
    public function bookSentimentDashboard(Book $book)
    {
        $stats = $this->reviewAnalysisService->getBookSentimentStats($book->id);
        
        $reviews = Review::where('book_id', $book->id)
            ->with('aiAnalysis', 'user')
            ->latest()
            ->paginate(20);

        return view('ai.sentiment-dashboard', compact('book', 'stats', 'reviews'));
    }

    /**
     * Show admin moderation queue
     */
    public function moderationQueue()
    {
        $flaggedReviews = Review::whereHas('aiAnalysis', function ($query) {
            $query->where('needs_moderation', true);
        })->with('aiAnalysis', 'book', 'user')->paginate(20);

        return view('ai.moderation-queue', compact('flaggedReviews'));
    }

    /**
     * Batch analyze all reviews for a book
     */
    public function analyzeBookReviews(Book $book)
    {
        try {
            $reviews = Review::where('book_id', $book->id)
                ->whereDoesntHave('aiAnalysis')
                ->get();

            $analyzed = 0;
            foreach ($reviews as $review) {
                try {
                    $this->reviewAnalysisService->analyzeReview($review);
                    $analyzed++;
                } catch (\Exception $e) {
                    Log::warning("Failed to analyze review {$review->id}: " . $e->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'message' => "Analyzed {$analyzed} out of {$reviews->count()} reviews",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}