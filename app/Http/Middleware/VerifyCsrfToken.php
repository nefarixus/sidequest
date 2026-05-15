<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;
use Illuminate\Http\Request;

class VerifyCsrfToken extends Middleware
{
    /**
     * @var array<int, string>
     */
    protected $except = [
        'api/login',
        'api/register',
    ];

    /** Пути без CSRF (прокси Vercel→Beget: сессия/csrf часто расходятся) */
    private const AUTH_PATHS = ['api/login', 'api/register'];

    public function handle(Request $request, Closure $next)
    {
        if ($this->isAuthEntry($request)) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }

    protected function inExceptArray($request): bool
    {
        if ($this->isAuthEntry($request)) {
            return true;
        }

        return parent::inExceptArray($request);
    }

    private function isAuthEntry(Request $request): bool
    {
        $path = trim($request->path(), '/');

        return in_array($path, self::AUTH_PATHS, true);
    }
}