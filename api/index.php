<?php

// 1. Включаем отображение всех ошибок PHP
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Оборачиваем весь процесс в try-catch
try {
    // ВАЖНО: Весь твой остальной код (require, $app = ..., и т.д.) 
    // должен находиться внутри этого блока try { ... }
    
    require __DIR__ . '/../vendor/autoload.php';
    
    // Твой код инициализации приложения...
    $app = require_once __DIR__ . '/../bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $response = $kernel->handle(
        $request = Illuminate\Http\Request::capture()
    );
    $response->send();
    $kernel->terminate($request, $response);

} catch (\Throwable $e) {
    // Если произойдет ЛЮБАЯ ошибка, мы увидим её на экране
    header('Content-Type: text/html; charset=utf-8');
    echo '<div style="background:#ffebee;padding:20px;border:1px solid #f44336;font-family:sans-serif;">';
    echo '<h1 style="color:#c62828;">Laravel Startup Error</h1>';
    echo '<p><b>Message:</b> ' . $e->getMessage() . '</p>';
    echo '<p><b>File:</b> ' . $e->getFile() . ' on line ' . $e->getLine() . '</p>';
    echo '<details><summary>Stack Trace</summary><pre>' . $e->getTraceAsString() . '</pre></details>';
    echo '</div>';
    die();
}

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

require __DIR__ . '/../public/index.php';
