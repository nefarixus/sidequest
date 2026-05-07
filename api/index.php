<?php

// 1. Включаем отображение ошибок, чтобы видеть, что не так с базой
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Настройка путей для Vercel (Read-only FS)
$isVercel = (getenv('VERCEL') !== false || getenv('VERCEL_ENV') !== false);

if ($isVercel) {
    $storagePath = '/tmp/storage';
    $cachePath   = '/tmp/bootstrap/cache';

    // Создаем нужные папки в /tmp
    $dirs = [
        $storagePath . '/framework/views',
        $storagePath . '/framework/cache/data',
        $storagePath . '/framework/sessions',
        $storagePath . '/logs',
        $cachePath
    ];

    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    // Переопределяем пути кэша Laravel на /tmp
    putenv("APP_STORAGE_PATH={$storagePath}");
    putenv("APP_CONFIG_CACHE={$cachePath}/config.php");
    putenv("APP_ROUTES_CACHE={$cachePath}/routes.php");
    putenv("APP_SERVICES_CACHE={$cachePath}/services.php");
    putenv("APP_PACKAGES_CACHE={$cachePath}/packages.php");
    putenv("VIEW_COMPILED_PATH={$storagePath}/framework/views");
}

// 3. Запуск Laravel
try {
    require __DIR__ . '/../vendor/autoload.php';
    $app = require_once __DIR__ . '/../bootstrap/app.php';

    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

    $response = $kernel->handle(
        $request = Illuminate\Http\Request::capture()
    );

    $response->send();
    $kernel->terminate($request, $response);

} catch (\Throwable $e) {
    // Вывод ошибки в HTML, если что-то пошло не так
    header('Content-Type: text/html; charset=utf-8');
    echo '<div style="background:#fff3e0;padding:20px;border:1px solid #ff9800;font-family:sans-serif;">';
    echo '<h2 style="color:#e65100;">Ошибка подключения или БД</h2>';
    echo '<p><b>Текст:</b> ' . $e->getMessage() . '</p>';
    echo '<p><b>Файл:</b> ' . $e->getFile() . ' (линия ' . $e->getLine() . ')</p>';
    echo '<pre style="background:#eee;padding:10px;">' . $e->getTraceAsString() . '</pre>';
    echo '</div>';
    die();
}