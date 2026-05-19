<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class BookApiController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::with('category');

        if ($request->filled('search')) {
            $query->where(function ($builder) use ($request) {
                $search = $request->search;
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('price_min')) {
            $query->where('price', '>=', (float) $request->price_min);
        }

        if ($request->filled('price_max')) {
            $query->where('price', '<=', (float) $request->price_max);
        }

        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'in_stock') {
                $query->where('stock_quantity', '>', 0);
            } elseif ($request->stock_status === 'out_of_stock') {
                $query->where('stock_quantity', '<=', 0);
            }
        }

        $fields = $this->normalizeFields($request->input('fields', 'id,title,author,isbn,price,stock_quantity,category'));        
        $books = $query->cursorPaginate(20);

        $payload = [
            'data' => $books->map(function ($book) use ($fields) {
                $row = [];
                foreach ($fields as $field) {
                    if ($field === 'category') {
                        $row['category'] = $book->category?->name;
                        continue;
                    }
                    if (Str::contains($field, '.')) {
                        $row[Str::camel($field)] = data_get($book, $field);
                        continue;
                    }
                    $row[Str::camel($field)] = $book->{$field};
                }

                return $row;
            }),
            'meta' => [
                'cursor' => $books->cursor(),
                'per_page' => $books->perPage(),
                'next_cursor' => $books->nextCursor()?->encode(),
            ],
        ];

        $etag = md5(json_encode($payload));
        $response = response()->json($payload);
        $response->headers->set('ETag', $etag);

        return $response;
    }

    protected function normalizeFields(string $fields): array
    {
        return collect(explode(',', $fields))
            ->map(fn ($field) => trim($field))
            ->filter()
            ->map(fn ($field) => Str::snake($field))
            ->unique()
            ->values()
            ->toArray();
    }
}
