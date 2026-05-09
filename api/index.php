<?php

$projectRoot = dirname(__DIR__);

// -----------------------------------------------------------------------
// FIX: PHP built-in server (used by Vercel) sets SCRIPT_NAME to
// /api/index.php. Symfony's Request class strips the /api directory
// from every REQUEST_URI, so POST /api/login becomes POST /login and
// Laravel can't find the route. Override SCRIPT_NAME before Laravel
// captures the request so the full /api/... path is preserved.
// -----------------------------------------------------------------------
$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $projectRoot . '/public/index.php';
$_SERVER['PHP_SELF']        = '/index.php';

// -----------------------------------------------------------------------
// Vercel has a read-only filesystem — redirect all writable paths to /tmp.
// Vercel automatically sets the VERCEL env variable.
// -----------------------------------------------------------------------
$isVercel = (getenv('VERCEL') !== false || getenv('VERCEL_ENV') !== false);

if ($isVercel) {
    $storagePath    = '/tmp/laravel/storage';
    $bootstrapCache = '/tmp/laravel/bootstrap/cache';

    // Create all directories Laravel needs to write to
    foreach ([
        $storagePath . '/framework/views',
        $storagePath . '/framework/cache/data',
        $storagePath . '/framework/sessions',
        $storagePath . '/logs',
        $storagePath . '/app/public',
        $bootstrapCache,
    ] as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    // Copy pre-compiled bootstrap cache files to /tmp so Laravel can rewrite them if needed
    foreach (['packages.php', 'services.php'] as $file) {
        $src  = $projectRoot . '/bootstrap/cache/' . $file;
        $dest = $bootstrapCache . '/' . $file;
        if (file_exists($src) && !file_exists($dest)) {
            copy($src, $dest);
        }
    }

    // Signal bootstrap/app.php to use the /tmp paths
    putenv('APP_STORAGE_PATH=' . $storagePath);
    $_ENV['APP_STORAGE_PATH']    = $storagePath;
    $_SERVER['APP_STORAGE_PATH'] = $storagePath;

    // -----------------------------------------------------------------------
    // Map Supabase <-> Vercel integration env vars to what Laravel expects.
    // The integration sets POSTGRES_* but NOT DATABASE_URL / DB_CONNECTION.
    // Use POSTGRES_URL_NON_POOLING (direct, no pgBouncer) because Laravel's
    // persistent connections are incompatible with pgBouncer transaction mode.
    // -----------------------------------------------------------------------
    $pgUrl = getenv('POSTGRES_URL_NON_POOLING')
          ?: getenv('POSTGRES_URL')
          ?: getenv('DATABASE_URL');

    if ($pgUrl) {
        // Strip ?pgbouncer=true and similar query params that break PDO
        $pgUrl = preg_replace('/\?.*$/', '', $pgUrl);

        putenv('DATABASE_URL=' . $pgUrl);
        $_ENV['DATABASE_URL']    = $pgUrl;
        $_SERVER['DATABASE_URL'] = $pgUrl;

        putenv('DB_CONNECTION=pgsql');
        $_ENV['DB_CONNECTION']    = 'pgsql';
        $_SERVER['DB_CONNECTION'] = 'pgsql';
    }
}

require $projectRoot . '/public/index.php';
