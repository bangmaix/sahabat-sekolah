<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        RateLimiter::for('public-reports', function (Request $request): Limit {
            $limit = max(1, (int) config('app.public_report_rate_limit', 10));
            $routeKey = $request->route()?->getName() ?: $request->path();

            return Limit::perMinute($limit)
                ->by($routeKey.'|'.(string) $request->ip())
                ->response(function (Request $request, array $headers): JsonResponse {
                    $retryAfter = (int) ($headers['Retry-After'] ?? 60);

                    return response()->json([
                        'success' => false,
                        'message' => "Terlalu banyak permintaan dalam waktu singkat. Mohon tunggu {$retryAfter} detik sebelum mencoba lagi.",
                    ], 429, $headers);
                });
        });
    }
}
