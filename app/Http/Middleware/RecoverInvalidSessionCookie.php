<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

/**
 * Битая session-cookie (смена APP_KEY, cookie driver) → 500 на всём API.
 */
class RecoverInvalidSessionCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        $name = config('session.cookie');
        $raw = $request->cookies->get($name);

        if ($raw !== null && $raw !== '') {
            try {
                Crypt::decrypt($raw, false);
            } catch (DecryptException) {
                $request->cookies->remove($name);
            }
        }

        return $next($request);
    }
}
