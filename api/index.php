<?php

// Vercel has a read-only filesystem — redirect all writable paths to /tmp
// Vercel automatically sets the VERCEL=1 environment variable
$isVercel = (getenv('VERCEL') !== false || getenv('VERCEL_ENV') !== false);

if ($isVercel) {
    $storagePath    = '/tmp/laravel/storage';
    $bootstrapCache = '/tmp/laravel/bootstrap/cache';
    $projectRoot    = dirname(__DIR__);

    // Create all directories Laravel needs to write to
    $dirs = [
        $storagePath . '/framework/views',
        $storagePath . '/framework/cache/data',
        $storagePath . '/framework/sessions',
        $storagePath . '/logs',
        $storagePath . '/app/public',
        $bootstrapCache,
    ];

    foreach ($dirs as $dir) {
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
    // The Vercel-Supabase integration sets POSTGRES_* variables but NOT
    // DATABASE_URL or DB_CONNECTION that Laravel reads.
    // We prefer POSTGRES_URL_NON_POOLING (direct, no pgBouncer) because
    // Laravel uses persistent connections which are incompatible with pooling.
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

require __DIR__ . '/../public/index.php';
