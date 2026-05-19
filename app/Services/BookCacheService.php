<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class BookCacheService
{
    private const CACHE_TTL = 3600; // 1 hour

    public function getCatalogCache(string $key, callable $callback)
    {
        return Cache::tags(['books', 'catalog'])
            ->remember($key, self::CACHE_TTL, $callback);
    }

    public function getCategoryCache(int $categoryId, callable $callback)
    {
        return Cache::tags(['books', "category:{$categoryId}"])
            ->remember("category:{$categoryId}:books", self::CACHE_TTL, $callback);
    }

    public function getBookByIsbn(string $isbn, callable $callback)
    {
        return Cache::tags(['books'])
            ->remember("book:isbn:{$isbn}", self::CACHE_TTL, $callback);
    }

    public function invalidateCatalog(): void
    {
        Cache::tags(['catalog'])->flush();
    }

    public function invalidateCategory(int $categoryId): void
    {
        Cache::tags(["category:{$categoryId}"])->flush();
    }

    public function invalidateBook(string $isbn): void
    {
        Cache::forget("book:isbn:{$isbn}");
    }

    public function invalidateAll(): void
    {
        Cache::tags(['books'])->flush();
    }
}