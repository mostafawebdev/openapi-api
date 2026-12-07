<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // 60 requests a minute per token. Keyed by the token itself so the limit
        // does not depend on middleware order.
        RateLimiter::for('api', function (Request $request) {
            $key = $request->bearerToken()
                ? hash('sha256', $request->bearerToken())
                : $request->ip();

            return Limit::perMinute(60)->by($key)->response(
                fn (Request $request, array $headers) => response()->json(
                    ['message' => 'Too many requests. The limit is 60 per minute per token.'],
                    429,
                    $headers,
                ),
            );
        });

        // Issuing a token is the one unauthenticated endpoint, so it is slower.
        RateLimiter::for('tokens', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
