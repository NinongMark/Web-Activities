<?php

namespace Database\Seeders;

use App\Models\Book;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MassBookSeeder extends Seeder
{
    public function run(): void
    {
        $targetCount = 1_000_000;
        $chunkSize = 50; // Reduced from 100 to avoid SQLite 999 variable limit
        $totalChunks = ceil($targetCount / $chunkSize);

        $this->command->info("Starting mass book seeding: {$targetCount} records in {$totalChunks} chunks");
        
        $bar = $this->command->getOutput()->createProgressBar($totalChunks);
        $bar->start();

        for ($i = 0; $i < $totalChunks; $i++) {
            $books = Book::factory()->count($chunkSize)->make()->map(function ($book) {
                return $book->attributesToArray();
            })->toArray();

            DB::table('books')->insert($books);
            $bar->advance();
        }

        $bar->finish();
        $this->command->newLine();
        $this->command->info("✓ Successfully seeded {$targetCount} books");
    }
}