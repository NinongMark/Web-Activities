<?php

namespace App\Repositories;

use App\Models\Book;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\Cache;

class BookRepository
{
    public function getActiveCatalog(int $perPage = 100): CursorPaginator
    {
        // Use covering index - select only indexed columns initially
        return Book::select([
                'books.id',
                'books.isbn',
                'books.title',
                'books.author',
                'books.price',
                'books.stock_quantity',
                'books.published_at',
                'books.category_id',
            ])
            ->with(['category' => function ($query) {
                $query->select('id', 'name', 'slug');
            }])
            ->where('is_active', true)
            ->orderBy('id', 'desc') // Changed: Use id only for faster sorting
            ->cursorPaginate($perPage);
    }

    public function findByIsbn(string $isbn): ?Book
    {
        return Cache::remember("book:isbn:{$isbn}", 3600, function () use ($isbn) {
            return Book::where('isbn', $isbn)
                ->with(['category:id,name,slug'])
                ->first();
        });
    }

    public function getBooksByCategory(int $categoryId, int $perPage = 100): CursorPaginator
    {
        return Book::select([
                'books.id',
                'books.isbn',
                'books.title',
                'books.author',
                'books.price',
                'books.stock_quantity',
                'books.published_at',
            ])
            ->where('category_id', $categoryId)
            ->where('is_active', true)
            ->orderBy('id', 'desc')
            ->cursorPaginate($perPage);
    }
}