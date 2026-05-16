Route::get('/download/{fileName}', [ProductDownloadController::class, 'download']);
// Удалить этот маршрут, так как он вызывает прямой запрос к B2
// Заменить на использование прокси через API