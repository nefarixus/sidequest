<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        // При прокси Vercel→Beget server-side session (database) иногда не сохраняется
        // между csrf-cookie и login — куки в браузере есть, 419 остаётся. См. SESSION_DRIVER=cookie.
        'api/login',
        'api/register',
    ];
}