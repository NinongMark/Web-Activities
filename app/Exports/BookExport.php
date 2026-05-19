<?php

namespace App\Exports;

use App\Models\Book;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;

class BookExport implements FromQuery, WithMapping, WithHeadings, WithChunkReading, WithBatchInserts
{
    /** @param array $filters @param array|null $columns */
    public function __construct(
        protected array $filters = [],
        protected ?array $columns = null
    ) {
    }

    public function query(): Builder
    {
        $q = Book::query()->with('category');

        if (! empty($this->filters['category_id'])) {
            $q->where('category_id', $this->filters['category_id']);
        }

        if (! empty($this->filters['price_min'])) {
            $q->where('price', '>=', (float) $this->filters['price_min']);
        }

        if (! empty($this->filters['price_max'])) {
            $q->where('price', '<=', (float) $this->filters['price_max']);
        }

        if (! empty($this->filters['stock_status'])) {
            $status = $this->filters['stock_status'];
            if ($status === 'in_stock') {
                $q->where('stock_quantity', '>', 0);
            }
            if ($status === 'out_of_stock') {
                $q->where('stock_quantity', '<=', 0);
            }
        }

        return $q->orderBy('id');
    }

    public function headings(): array
    {
        $cols = $this->columns ?: ['isbn', 'title', 'author', 'price', 'stock_quantity', 'category', 'description'];

        return array_map(function ($c) {
            return match ($c) {
                'stock_quantity' => 'Stock',
                'category' => 'Category',
                default => ucfirst(str_replace('_', ' ', (string) $c)),
            };
        }, $cols);
    }

    public function map($book): array
    {
        $cols = $this->columns ?: ['isbn', 'title', 'author', 'price', 'stock_quantity', 'category', 'description'];

        $out = [];
        foreach ($cols as $c) {
            $out[] = match ($c) {
                'category' => $book->category?->name,
                default => $book->{$c},
            };
        }

        return $out;
    }

    public function chunkSize(): int
    {
        return 1000;
    }

    public function batchSize(): int
    {
        return 1000;
    }
}

