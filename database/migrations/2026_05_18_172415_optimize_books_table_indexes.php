<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            // Composite index for common filtering patterns
            $table->index(
                ['category_id', 'published_at', 'is_active'],
                'idx_books_catalog_filter'
            );

            // Covering index for price range queries
            $table->index(
                ['price', 'stock_quantity', 'id'],
                'idx_books_price_stock'
            );

            // Index for active-book filtering
            $table->index('is_active', 'idx_books_active');

            // ISBN lookup index
            $table->index('isbn', 'idx_books_isbn_lookup');
        });

        // Full-text index only for MySQL/PostgreSQL (skip for SQLite)
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('books', function (Blueprint $table) {
                $table->fullText(['title', 'description'], 'idx_books_fulltext');
            });
        }
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropIndex('idx_books_catalog_filter');
            $table->dropIndex('idx_books_price_stock');
            $table->dropIndex('idx_books_active');
            $table->dropIndex('idx_books_isbn_lookup');
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('books', function (Blueprint $table) {
                $table->dropFullText('idx_books_fulltext');
            });
        }
    }
};