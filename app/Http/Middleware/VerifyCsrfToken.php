<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * @var array<int, string>
     */
    protected $except = [
        'api/login',
        'api/register',
        'api/gamification/*',
        'api/logout',
    ];

    /** @var array<int, string> */
    private const AUTH_PATHS = ['api/login', 'api/register'];

    /**
     * @param  \Illuminate\Http\Request  $request
     */
    public function handle($request, Closure $next)
    {
        if ($this->shouldSkipCsrf($request)) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     */
    protected function inExceptArray($request)
    {
        if ($this->shouldSkipCsrf($request)) {
            return true;
        }

        return parent::inExceptArray($request);
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     */
    private function shouldSkipCsrf($request): bool
    {
        if ($request->bearerToken()) {
            return true;
        }

        $path = trim($request->path(), '/');

        if (in_array($path, self::AUTH_PATHS, true)) {
            return true;
        }

        if (str_starts_with($path, 'api/gamification/')) {
            return true;
        }

        return false;
    }
}
