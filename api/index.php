<?php

// Vercel has a read-only filesystem — redirect all writable paths to /tmp

$storagePath  = '/tmp/laravel/storage';
$bootstrapPath = '/tmp/laravel/bootstrap/cache';
$projectRoot  = dirname(__DIR__);

// Create all directories Laravel needs to write to
$dirs = [
    $storagePath . '/framework/views',
    $storagePath . '/framework/cache/data',
    $storagePath . '/framework/sessions',
    $storagePath . '/logs',
    $storagePath . '/app/public',
    $bootstrapPath,
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Copy pre-compiled bootstrap cache files to /tmp on first request
// (they exist in the read-only deploy package but need a writable copy)
$cacheSource = $projectRoot . '/bootstrap/cache';
foreach (['packages.php', 'services.php'] as $file) {
    $src  = $cacheSource . '/' . $file;
    $dest = $bootstrapPath . '/' . $file;
    if (file_exists($src) && !file_exists($dest)) {
        copy($src, $dest);
    }
}

// Tell Laravel where writable storage and bootstrap cache live
$_ENV['APP_STORAGE_PATH'] = $storagePath;

require __DIR__ . '/../public/index.php';
