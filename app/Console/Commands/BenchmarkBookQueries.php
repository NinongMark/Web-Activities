<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Repositories\BookRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BenchmarkBookQueries extends Command
{
    protected $signature = 'benchmark:books {--iterations=100}';
    protected $description = 'Benchmark critical book queries and validate performance targets';

    private array $results = [];
    private array $targets = [
        'catalog_listing' => 100,      // ms
        'isbn_lookup' => 50,           // ms
        'category_filter' => 150,      // ms
    ];

    public function handle(BookRepository $repository): int
    {
        $iterations = (int) $this->option('iterations');
        
        $this->info("Running benchmarks with {$iterations} iterations...\n");

        // Warmup
        $this->info('Warming up cache...');
        $repository->getActiveCatalog(100);
        $this->line('');

        // Test 1: Catalog Listing
        $this->benchmark('Catalog Listing (100 records/page)', $iterations, function () use ($repository) {
            $repository->getActiveCatalog(100);
        });

        // Test 2: ISBN Lookup
        $isbn = Book::where('is_active', true)->value('isbn');
        if ($isbn) {
            $this->benchmark('ISBN Lookup (exact match)', $iterations, function () use ($repository, $isbn) {
                $repository->findByIsbn($isbn);
            });
        }

        // Test 3: Category Filter
        $categoryId = Book::where('is_active', true)->value('category_id');
        if ($categoryId) {
            $this->benchmark('Category Filter', $iterations, function () use ($repository, $categoryId) {
                $repository->getBooksByCategory($categoryId, 100);
            });
        }

        // Display results
        $this->displayResults();

        return $this->validateTargets() ? 0 : 1;
    }

    private function benchmark(string $name, int $iterations, callable $callback): void
    {
        $times = [];

        for ($i = 0; $i < $iterations; $i++) {
            $start = microtime(true);
            $callback();
            $times[] = (microtime(true) - $start) * 1000; // Convert to ms
        }

        $this->results[$name] = [
            'avg' => round(array_sum($times) / count($times), 2),
            'min' => round(min($times), 2),
            'max' => round(max($times), 2),
            'total' => round(array_sum($times), 2),
        ];

        $this->info("✓ {$name} completed");
    }

    private function displayResults(): void
    {
        $this->line("\n" . str_repeat('=', 70));
        $this->info('BENCHMARK RESULTS');
        $this->line(str_repeat('=', 70) . "\n");

        $headers = ['Query Type', 'Avg (ms)', 'Min (ms)', 'Max (ms)', 'Target (ms)', 'Status'];
        $rows = [];

        foreach ($this->results as $name => $stats) {
            $target = $this->getTarget($name);
            $status = $stats['avg'] <= $target ? '<fg=green>PASS</>' : '<fg=red>FAIL</>';
            
            $rows[] = [
                $name,
                $stats['avg'],
                $stats['min'],
                $stats['max'],
                $target,
                $status,
            ];
        }

        $this->table($headers, $rows);
    }

    private function getTarget(string $name): int
    {
        if (str_contains($name, 'Catalog')) return $this->targets['catalog_listing'];
        if (str_contains($name, 'ISBN')) return $this->targets['isbn_lookup'];
        if (str_contains($name, 'Category')) return $this->targets['category_filter'];
        
        return 300;
    }

    private function validateTargets(): bool
    {
        foreach ($this->results as $name => $stats) {
            if ($stats['avg'] > $this->getTarget($name)) {
                return false;
            }
        }
        
        return true;
    }
}