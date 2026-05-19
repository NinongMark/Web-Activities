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

    // Full-text index (MySQL 5.7+ / PostgreSQL)
    $table->fullText(['title', 'description'], 'idx_books_fulltext');

    // Index for active-book filtering
    $table->index('is_active', 'idx_books_active');

    // ISBN lookup index
    $table->index('isbn', 'idx_books_isbn_lookup');
});