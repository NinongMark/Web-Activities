<?php

namespace App\Observers;

use App\Models\Book;
use App\Services\BookCacheService;

class BookObserver
{
    public function __construct(
        private BookCacheService $cacheService
    ) {}

    public function created(Book $book): void
    {
        $this->invalidateCache($book);
    }

    public function updated(Book $book): void
    {
        $this->invalidateCache($book);
    }

    public function deleted(Book $book): void
    {
        $this->invalidateCache($book);
    }

    private function invalidateCache(Book $book): void
    {
        $this->cacheService->invalidateCatalog();
        $this->cacheService->invalidateBook($book->isbn);
        
        if ($book->category_id) {
            $this->cacheService->invalidateCategory($book->category_id);
        }
    }
}