<?php

namespace App\Providers;

use App\Models\ApiRateLimitHit;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\Review;
use App\Observers\BookObserver;
use App\Policies\BookPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\OrderPolicy;
use App\Policies\ReviewPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Book::observe(BookObserver::class);

        RateLimiter::for('api', function (Request $request) {
            $limits = $this->determineApiLimits($request);
            $key = $request->user()?->id ?: $request->ip();

            $responseCallback = function () use ($request, $key, $limits) {
                $retryAfter = RateLimiter::availableIn($key);

                try {
                    ApiRateLimitHit::create([
                        'user_id' => $request->user()?->id,
                        'ip_address' => $request->ip(),
                        'endpoint' => $request->path(),
                        'limit' => $limits['per_second'],
                        'remaining' => 0,
                        'status' => 'throttled',
                        'metadata' => [
                            'method' => $request->method(),
                            'route' => optional($request->route())->getName(),
                            'query' => $request->query(),
                            'retry_after' => $retryAfter,
                        ],
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('Failed to record API rate limit hit: '.$e->getMessage());
                }

                return response()->json([
                    'message' => 'Too many requests.',
                    'code' => 429,
                    'limit' => $limits['per_second'],
                    'retry_after_seconds' => $retryAfter,
                ], 429)
                ->header('X-RateLimit-Limit', $limits['per_second'])
                ->header('X-RateLimit-Remaining', 0)
                ->header('Retry-After', $retryAfter);
            };

            return [
                Limit::perSecond($limits['per_second'])->by($key)->response($responseCallback),
                Limit::perMinute($limits['per_minute'])->by($key)->response($responseCallback),
            ];
        });

        RateLimiter::for('auth', function (Request $request) {
            $key = $request->input('email', $request->ip());

            return Limit::perMinute(10)
                ->by($key)
                ->response(function () {
                    return response()->json([
                        'message' => 'Authentication requests are limited. Please try again later.',
                        'code' => 429,
                    ], 429)
                    ->header('X-RateLimit-Limit', 10)
                    ->header('X-RateLimit-Remaining', 0)
                    ->header('Retry-After', 60);
                });
        });
    }

    protected function determineApiLimits(Request $request): array
    {
        if ($request->user()?->isAdmin()) {
            return ['per_second' => 20, 'per_minute' => 1000];
        }

        if ($request->user()?->role === 'premium' || $request->user()?->role === 'vip') {
            return ['per_second' => 5, 'per_minute' => 300];
        }

        if ($request->user()) {
            return ['per_second' => 2, 'per_minute' => 120];
        }

        return ['per_second' => 1, 'per_minute' => 30];
    }
}