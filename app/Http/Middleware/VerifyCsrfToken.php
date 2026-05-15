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
    ];

    /** @var array<int, string> */
    private const AUTH_PATHS = ['api/login', 'api/register'];

    /**
     * Сигнатура как у родителя ($request без типа) — иначе FatalError на Beget.
     *
     * @param  \Illuminate\Http\Request  $request
     */
    public function handle($request, Closure $next)
    {
        if ($this->isAuthEntry($request)) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     */
    protected function inExceptArray($request)
    {
        if ($this->isAuthEntry($request)) {
            return true;
        }

        return parent::inExceptArray($request);
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     */
    private function isAuthEntry($request): bool
    {
        $path = trim($request->path(), '/');

        return in_array($path, self::AUTH_PATHS, true);
    }
}
