<?php

// Vercel has a read-only filesystem — redirect all writable paths to /tmp
// Vercel automatically sets the VERCEL=1 environment variable
$isVercel = (getenv('VERCEL') !== false || getenv('VERCEL_ENV') !== false);

if ($isVercel) {
    $storagePath   = '/tmp/laravel/storage';
    $bootstrapCache = '/tmp/laravel/bootstrap/cache';
    $projectRoot   = dirname(__DIR__);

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

    // Copy pre-compiled bootstrap cache files to /tmp (read from read-only deploy, write to /tmp)
    foreach (['packages.php', 'services.php'] as $file) {
        $src  = $projectRoot . '/bootstrap/cache/' . $file;
        $dest = $bootstrapCache . '/' . $file;
        if (file_exists($src) && !file_exists($dest)) {
            copy($src, $dest);
        }
    }

    // Signal bootstrap/app.php to use the /tmp paths
    putenv('APP_STORAGE_PATH=' . $storagePath);
    $_ENV['APP_STORAGE_PATH'] = $storagePath;
    $_SERVER['APP_STORAGE_PATH'] = $storagePath;
}

die("APP_KEY is: " . getenv('APP_KEY'));
require __DIR__ . '/../public/index.php';
