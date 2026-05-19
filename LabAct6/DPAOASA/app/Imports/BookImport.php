<?php

namespace App\Imports;

use App\Models\Book;

use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\ShouldQueue;
use Maatwebsite\Excel\Validators\Failure;


class BookImport implements ToModel, WithHeadingRow, WithValidation, WithBatchInserts, WithChunkReading, ShouldQueue, SkipsOnFailure
{
    use Importable, SkipsFailures;

    /**
     * @param string $duplicateMode skip|update
     */
    public function __construct(
        protected string $duplicateMode = 'skip',
        protected ?int $importLogId = null
    ) {
    }

    public function model(array $row): ?Book
    {
        $isbn = (string) ($row['isbn'] ?? '');
        $isbn = trim($isbn);

        $attributes = [
            'category_id' => $this->resolveCategoryId($row['category'] ?? null),
            'title' => (string) ($row['title'] ?? ''),
            'author' => (string) ($row['author'] ?? ''),
            'isbn' => $isbn,
            'price' => (float) ($row['price'] ?? 0),
            'stock_quantity' => (int) ($row['stock'] ?? 0),
            'description' => isset($row['description']) ? (string) $row['description'] : null,
        ];

        if ($this->duplicateMode === 'update') {
            return Book::updateOrCreate(
                ['isbn' => $isbn],
                $attributes
            );
        }

        // skip
        if (Book::where('isbn', $isbn)->exists()) {
            return null;
        }

        return new Book($attributes);
    }

    public function rules(): array
    {
        return [
            'isbn' => ['required', 'string', 'distinct'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'stock' => ['required', 'integer', 'min:0'],
            'category' => ['required', 'string', 'max:255', 'exists:categories,name'],
            'description' => ['nullable', 'string'],
        ];
    }

    public function chunkSize(): int
    {
        return 1000;
    }

    public function batchSize(): int
    {
        return 1000;
    }

    public function startRow(): int
    {
        return 2; // header row
    }

    protected function resolveCategoryId(?string $categoryName): ?int
    {
        if (! $categoryName) {
            return null;
        }

        return \App\Models\Category::where('name', $categoryName)->value('id');
    }
}

