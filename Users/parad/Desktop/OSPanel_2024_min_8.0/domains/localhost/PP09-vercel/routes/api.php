// Добавить маршрут для скачивания через прокси (уже есть, но проверим)
Route::get('/b2-download/{key}', [B2DownloadProxyController::class, 'download'])
    ->where('key', '.*')
    ->withoutMiddleware($publicWithoutSession);
// Этот маршрут уже существует — убедитесь, что он активен