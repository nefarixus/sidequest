<?php

namespace App;

use Illuminate\Foundation\Application;

/**
 * Custom Application for Vercel — overrides bootstrap/cache path
 * to a writable /tmp directory since Vercel's filesystem is read-only.
 */
class VercelApplication extends Application
{
    public function bootstrapPath($path = '')
    {
        $base = '/tmp/laravel/bootstrap';
        return $base . ($path ? DIRECTORY_SEPARATOR . $path : $path);
    }
}
