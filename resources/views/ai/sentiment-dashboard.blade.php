@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8" style="color: black;">
    <h1 class="text-3xl font-bold mb-6" style="color: black;">AI Sentiment Analysis - {{ $book->title }}</h1>
    
    <!-- Sentiment Statistics Card -->
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6" style="color: black;">
        <div class="p-6">
            <h3 class="text-lg font-semibold mb-4" style="color: black;">Sentiment Overview</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <div class="text-sm" style="color: black;">Total Reviews</div>
                    <div class="text-2xl font-bold" style="color: black;">{{ $stats['total_reviews'] }}</div>
                </div>
                
                <div class="bg-green-50 p-4 rounded-lg">
                    <div class="text-sm" style="color: black;">Positive</div>
                    <div class="text-2xl font-bold text-green-600">{{ $stats['positive'] }}</div>
                </div>
                
                <div class="bg-red-50 p-4 rounded-lg">
                    <div class="text-sm" style="color: black;">Negative</div>
                    <div class="text-2xl font-bold text-red-600">{{ $stats['negative'] }}</div>
                </div>
                
                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="text-sm" style="color: black;">Neutral</div>
                    <div class="text-2xl font-bold text-gray-600">{{ $stats['neutral'] }}</div>
                </div>
            </div>
            
            @if($stats['average_score'])
                <div class="mt-4">
                    <div class="text-sm" style="color: black;">Average Sentiment Score</div>
                    <div class="text-xl font-bold {{ $stats['average_score'] > 0 ? 'text-green-600' : ($stats['average_score'] < 0 ? 'text-red-600' : 'text-gray-600') }}">
                        {{ number_format($stats['average_score'], 2) }}
                    </div>
                </div>
            @endif
            
            <!-- Analyze All Button -->
            <div class="mt-4">
                <form action="{{ route('books.analyze-reviews', $book) }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                        Analyze All Unanalyzed Reviews
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Reviews List -->
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg" style="color: black;">
        <div class="p-6">
            <h3 class="text-lg font-semibold mb-4" style="color: black;">Reviews with AI Analysis</h3>
            
            @forelse($reviews as $review)
                <div class="border-b pb-4 mb-4 last:border-b-0">
                    <div class="flex justify-between items-start mb-2">
                        <div>
                            <div class="font-semibold" style="color: black;">{{ $review->user->name ?? 'Anonymous' }}</div>
                            <div class="text-sm" style="color: black;">Rating: {{ $review->rating }}/5</div>
                        </div>
                        <div class="text-sm" style="color: black;">{{ $review->created_at->diffForHumans() }}</div>
                    </div>
                    
                    <p class="mb-2" style="color: black;">{{ $review->comment }}</p>
                    
                    @if($review->aiAnalysis)
                        <div class="bg-gray-50 p-3 rounded mt-2">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="text-xs font-semibold px-2 py-1 rounded 
                                    {{ $review->aiAnalysis->sentiment === 'positive' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $review->aiAnalysis->sentiment === 'negative' ? 'bg-red-100 text-red-800' : '' }}
                                    {{ $review->aiAnalysis->sentiment === 'neutral' ? 'bg-gray-100 text-gray-800' : '' }}">
                                    {{ ucfirst($review->aiAnalysis->sentiment) }}
                                </span>
                                <span class="text-xs" style="color: black;">Score: {{ $review->aiAnalysis->sentiment_score }}</span>
                                <span class="text-xs" style="color: black;">Confidence: {{ number_format($review->aiAnalysis->confidence * 100, 0) }}%</span>
                                <span class="text-xs" style="color: black;">by {{ $review->aiAnalysis->ai_provider }}</span>
                            </div>
                            
                            @if($review->aiAnalysis->summary)
                                <p class="text-sm italic" style="color: black;">{{ $review->aiAnalysis->summary }}</p>
                            @endif
                            
                            @if($review->aiAnalysis->needs_moderation)
                                <div class="mt-2 text-xs text-red-600">
                                    ⚠️ Flagged for moderation: {{ $review->aiAnalysis->moderation_reason }}
                                </div>
                            @endif
                        </div>
                    @else
                        <form action="{{ route('reviews.analyze', $review) }}" method="POST" class="mt-2">
                            @csrf
                            <button type="submit" class="text-sm bg-gray-200 hover:bg-gray-300 px-3 py-1 rounded" style="color: black;">
                                Analyze with AI
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <p style="color: black;">No reviews yet.</p>
            @endforelse
            
            @if($reviews->hasPages())
                <div class="mt-4">
                    {{ $reviews->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection