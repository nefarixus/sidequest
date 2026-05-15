<?php

namespace App\Http\Middleware;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

class EncryptCookies extends Middleware
{
    /**
     * @var array<int, string>
     */
    protected $except = [
        'XSRF-TOKEN',
    ];

    /** Битые куки из другого APP_KEY / домена — иначе 500 на всём API */
    protected function decryptCookie($name, $cookie)
    {
        try {
            return parent::decryptCookie($name, $cookie);
        } catch (DecryptException) {
            return null;
        }
    }
}