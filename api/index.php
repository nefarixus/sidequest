<?php

// 1. Включаем отображение ошибок для отладки (потом можно выключить)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Логика адаптации под файловую систему Vercel (Read-only)
$isVercel = (getenv('VERCEL') !== false || getenv('VERCEL_ENV') !== false);

if ($isVercel) {
    $storagePath   = '/tmp/laravel/storage';
    $bootstrapCache = '/tmp/laravel/bootstrap/cache';
    $projectRoot   = dirname(__DIR__);

    // Создаем структуру папок в /tmp, где разрешена запись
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

    // Копируем системные файлы кэша в /tmp
    foreach (['packages.php', 'services.php'] as $file) {
        $src  = $projectRoot . '/bootstrap/cache/' . $file;
        $dest = $bootstrapCache . '/' . $file;
        if (file_exists($src) && !file_exists($dest)) {
            copy($src, $dest);
        }
    }

    // Перенаправляем переменные окружения на временные папки
    putenv('APP_STORAGE_PATH=' . $storagePath);
    putenv("APP_CONFIG_CACHE={$bootstrapCache}/config.php");
    putenv("APP_ROUTES_CACHE={$bootstrapCache}/routes.php");
    putenv("APP_SERVICES_CACHE={$bootstrapCache}/services.php");
    putenv("APP_PACKAGES_CACHE={$bootstrapCache}/packages.php");
    putenv("VIEW_COMPILED_PATH=/tmp/laravel/storage/framework/views");

    $_ENV['APP_STORAGE_PATH'] = $storagePath;
    $_SERVER['APP_STORAGE_PATH'] = $storagePath;
}

// 3. Запуск приложения (Point of Entry)
try {
    // Подключаем автозагрузчик
    require __DIR__ . '/../vendor/autoload.php';

    // Загружаем само приложение
    $app = require_once __DIR__ . '/../bootstrap/app.php';

    // Обработка входящего запроса через ядро Laravel
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

    $response = $kernel->handle(
        $request = Illuminate\Http\Request::capture()
    );

    // Отправляем ответ пользователю
    $response->send();

    $kernel->terminate($request, $response);

} catch (\Throwable $e) {
    // Если Laravel не смог запуститься — выводим ошибку на экран (для диагностики)
    header('Content-Type: text/html; charset=utf-8');
    echo '<div style="background:#ffebee;padding:20px;border:1px solid #f44336;font-family:sans-serif;">';
    echo '<h1 style="color:#c62828;">Критическая ошибка запуска</h1>';
    echo '<p><b>Сообщение:</b> ' . $e->getMessage() . '</p>';
    echo '<p><b>Файл:</b> ' . $e->getFile() . ' на строке ' . $e->getLine() . '</p>';
    echo '<pre>' . $e->getTraceAsString() . '</pre>';
    echo '</div>';
    die();
}