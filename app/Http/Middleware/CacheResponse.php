<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CacheResponse
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Cache public API responses aggressively
        if (app()->environment('production') && $this->shouldCache($request)) {
            $response->header('Cache-Control', 'public, max-age=3600, s-maxage=3600');
            $response->header('Vary', 'Accept, Authorization');
        }

        return $response;
    }

    protected function shouldCache(Request $request): bool
    {
        // Don't cache authenticated routes or POST requests
        if ($request->user() || $request->method() !== 'GET') {
            return false;
        }

        // Cache these public routes
        $cacheableRoutes = [
            'api/products',
            'api/categories',
            'api/tags',
            'api/news',
        ];

        foreach ($cacheableRoutes as $route) {
            if (str_starts_with($request->path(), $route)) {
                return true;
            }
        }

        return false;
    }
}