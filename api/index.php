<?php

// Vercel has a read-only filesystem — redirect Laravel storage to /tmp
$storagePath = '/tmp/laravel/storage';

$dirs = [
    $storagePath . '/framework/views',
    $storagePath . '/framework/cache/data',
    $storagePath . '/framework/sessions',
    $storagePath . '/logs',
    $storagePath . '/app/public',
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Point Laravel to /tmp storage
$_ENV['APP_STORAGE_PATH'] = $storagePath;

require __DIR__ . '/../public/index.php';
