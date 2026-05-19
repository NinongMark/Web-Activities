<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        // Get some books and users
        $books = Book::take(10)->get();
        $users = User::all();

        if ($books->isEmpty() || $users->isEmpty()) {
            $this->command->warn('Please seed books and users first!');
            return;
        }

        $sampleReviews = [
            ['rating' => 5, 'comment' => 'This book is absolutely amazing! Best read of the year. Highly recommend to everyone!'],
            ['rating' => 5, 'comment' => 'Fantastic storytelling and character development. Could not put it down!'],
            ['rating' => 4, 'comment' => 'Really enjoyed this book. Well written with great pacing. Just a few minor issues.'],
            ['rating' => 4, 'comment' => 'Good book overall. The plot was engaging though the ending felt rushed.'],
            ['rating' => 3, 'comment' => 'Decent read. Nothing special but not bad either. Average experience.'],
            ['rating' => 3, 'comment' => 'It was okay. Some parts were good, others were boring.'],
            ['rating' => 2, 'comment' => 'Disappointed with this one. The story dragged and characters were flat.'],
            ['rating' => 2, 'comment' => 'Not worth the hype. Found it boring and predictable.'],
            ['rating' => 1, 'comment' => 'Terrible book. Waste of time and money. Do not recommend at all!'],
            ['rating' => 1, 'comment' => 'Absolutely horrible. Poor writing and terrible plot. Worst book ever!'],
            ['rating' => 1, 'comment' => 'This is spam! Buy cheap products at example.com! Click here now!!!'],
            ['rating' => 5, 'comment' => 'F*** this s*** is amazing! Best f***ing book ever written!'],
        ];

        foreach ($books as $book) {
            // Shuffle users to get unique ones
            $shuffledUsers = $users->shuffle();
            
            // Add 3-5 reviews per book (but not more than available users)
            $numReviews = min(rand(3, 5), $shuffledUsers->count());
            
            for ($i = 0; $i < $numReviews; $i++) {
                $reviewData = $sampleReviews[array_rand($sampleReviews)];
                $user = $shuffledUsers[$i];
                
                // Check if review already exists
                $exists = Review::where('book_id', $book->id)
                    ->where('user_id', $user->id)
                    ->exists();
                
                if (!$exists) {
                    Review::create([
                        'book_id' => $book->id,
                        'user_id' => $user->id,
                        'rating' => $reviewData['rating'],
                        'comment' => $reviewData['comment'],
                        'status' => 'approved',
                    ]);
                }
            }
        }

        $this->command->info('Created sample reviews!');
    }
}