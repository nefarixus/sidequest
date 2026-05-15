<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * CSRF для SPA (Vercel). Дублирует sanctum/csrf-cookie, но через /api/* —
 * не попадает под catch-all в routes/web.php на Beget.
 */
class CsrfCookieController extends Controller
{
    public function show(Request $request)
    {
        $token = csrf_token();

        return response()->noContent()
            ->cookie(
                'XSRF-TOKEN',
                $token,
                config('session.lifetime', 120),
                '/',
                config('session.domain'),
                config('session.secure', false),
                false,
                false,
                config('session.same_site', 'lax')
            );
    }
}
