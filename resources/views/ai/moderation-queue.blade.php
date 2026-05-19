@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-6">AI Moderation Queue</h1>
    
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
        <div class="p-6">
            <h3 class="text-lg font-semibold mb-4">Reviews Flagged by AI</h3>
            
            @forelse($flaggedReviews as $review)
                <div class="border-b pb-4 mb-4 last:border-b-0 bg-red-50 p-4 rounded">
                    <div class="flex justify-between items-start mb-2">
                        <div>
                            <div class="font-semibold">{{ $review->user->name ?? 'Anonymous' }}</div>
                            <div class="text-sm text-gray-600">
                                Book: <a href="{{ route('books.show', $review->book) }}" class="text-blue-600 hover:underline">{{ $review->book->title }}</a>
                            </div>
                        </div>
                        <div class="text-sm text-gray-500">{{ $review->created_at->diffForHumans() }}</div>
                    </div>
                    
                    <p class="text-gray-700 mb-2">{{ $review->comment }}</p>
                    
                    @if($review->aiAnalysis)
                        <div class="bg-white p-3 rounded mt-2 border-l-4 border-red-500">
                            <div class="text-sm font-semibold text-red-600 mb-1">
                                ⚠️ AI Flag: {{ $review->aiAnalysis->moderation_reason }}
                            </div>
                            <div class="text-xs text-gray-600">
                                Sentiment: {{ ucfirst($review->aiAnalysis->sentiment) }} 
                                (Score: {{ $review->aiAnalysis->sentiment_score }})
                            </div>
                            <div class="text-xs text-gray-500 mt-1">
                                Analyzed by {{ $review->aiAnalysis->ai_provider }}
                            </div>
                        </div>
                    @endif
                    
                    <div class="mt-3 flex gap-2">
                        <form action="{{ route('reviews.approve', $review) }}" method="POST">
                            @csrf
                            <button type="submit" class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-sm">
                                Approve
                            </button>
                        </form>
                        
                        <form action="{{ route('reviews.reject', $review) }}" method="POST">
                            @csrf
                            <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-sm">
                                Reject
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-gray-500">No reviews flagged for moderation.</p>
            @endforelse
            
            <div class="mt-4">
                {{ $flaggedReviews->links() }}
            </div>
        </div>
    </div>
</div>
@endsection