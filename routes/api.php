<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccessoryController;
use App\Http\Controllers\AdminAccessoryController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\GamificationController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\AdminGamificationController;
use App\Http\Controllers\CsrfCookieController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\B2DownloadProxyController;
use App\Http\Controllers\AdminConfigController;
use App\Http\Controllers\AdminFormUploadController;
use App\Http\Controllers\AdminCorsController;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

/** Публичный каталог без сессии */
$publicWithoutSession = [
    EnsureFrontendRequestsAreStateful::class,
    \App\Http\Middleware\RecoverInvalidSessionCookie::class,
    \App\Http\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
];

Route::get('/health', [HealthController::class, 'show'])->withoutMiddleware($publicWithoutSession);
Route::get('/csrf-cookie', [CsrfCookieController::class, 'show']);
Route::post('/login', [AuthController::class, 'login'])->withoutMiddleware($publicWithoutSession);
Route::post('/register', [AuthController::class, 'register'])->withoutMiddleware($publicWithoutSession);
Route::post('/password/reset', [AuthController::class, 'passwordReset'])->withoutMiddleware($publicWithoutSession);
Route::post('/password/reset/confirm', [AuthController::class, 'resetPassword'])->withoutMiddleware($publicWithoutSession);
Route::post('/logout', [UserController::class, 'logout'])->withoutMiddleware($publicWithoutSession);
Route::get('/auth/vk', [SocialAuthController::class, 'redirectToVk']);
Route::get('/auth/vk/callback', [SocialAuthController::class, 'handleVkCallback']);
Route::get('/setup', [SetupController::class, 'run']);
Route::get('/setup/fix-sequences', [SetupController::class, 'fixSequences']);
Route::get('/categories', [CategoryController::class, 'index'])->withoutMiddleware($publicWithoutSession);
Route::get('/categories/{slug}', [CategoryController::class, 'show'])->withoutMiddleware($publicWithoutSession);
Route::get('/tags', [TagController::class, 'index'])->withoutMiddleware($publicWithoutSession);
Route::get('/tags/{slug}', [TagController::class, 'show'])->withoutMiddleware($publicWithoutSession);
Route::get('/images/{id}', [ImageController::class, 'show'])->whereNumber('id')->withoutMiddleware($publicWithoutSession);
Route::get('/storage/{path}', [ImageController::class, 'storage'])->where('path', '.*')->withoutMiddleware($publicWithoutSession);
Route::get('/news/latest', [NewsController::class, 'latest'])->withoutMiddleware($publicWithoutSession);
Route::get('/news', [NewsController::class, 'index'])->withoutMiddleware($publicWithoutSession);
Route::get('/news/{slug}', [NewsController::class, 'show'])->withoutMiddleware($publicWithoutSession);
Route::get('/products/count', [AdminController::class, 'productsCount'])->withoutMiddleware($publicWithoutSession);
Route::get('/products', [ProductController::class, 'index'])->withoutMiddleware($publicWithoutSession);
Route::get('/products/{id}', [ProductController::class, 'show'])->withoutMiddleware($publicWithoutSession);
Route::get('/products/{id}/reviews', [ReviewController::class, 'index'])->withoutMiddleware($publicWithoutSession);
Route::get('/products/{id}/similar', [ProductController::class, 'similar'])->withoutMiddleware($publicWithoutSession);

// Форма загрузки на Beget (public — открывается в новой вкладке)
Route::get('/admin/form-upload', [AdminFormUploadController::class, 'showForm'])->withoutMiddleware($publicWithoutSession);
Route::post('/admin/form-upload', [AdminFormUploadController::class, 'uploadForm'])->withoutMiddleware($publicWithoutSession);

// Маршрут для обслуживания файлов из storage (для файлов аксессуаров)
Route::get('/storage/{path}', function (string $path) {
    $fullPath = storage_path('app/public/' . $path);
    
    if (!file_exists($fullPath)) {
        abort(404);
    }
    
    $mimeType = mime_content_type($fullPath);
    $response = response()->file($fullPath, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=31536000',
    ]);
    
    return $response;
})->where('path', '.*')->withoutMiddleware($publicWithoutSession);

// Аутентифицированные маршруты
Route::middleware('auth:sanctum')->withoutMiddleware($publicWithoutSession)->group(function () {
    Route::get('/user', [UserController::class, 'show']);
    Route::get('/user/avatar', [UserController::class, 'avatar']);
    Route::post('/user/avatar', [UserController::class, 'updateAvatar']);
    Route::post('/user/profile', [UserController::class, 'updateProfile']);
    Route::get('/user/orders', [UserController::class, 'orders']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::get('/user/library', [LibraryController::class, 'index']);
    Route::post('/library', [LibraryController::class, 'store']);
    Route::get('/products/{id}/download', [ProductController::class, 'download'])->whereNumber('id');
    Route::post('/checkout', [CheckoutController::class, 'checkout']);
    Route::post('/products/{id}/reviews', [ReviewController::class, 'store']);
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::get('/favorites/ids', [FavoriteController::class, 'ids']);
    Route::post('/favorites/toggle', [FavoriteController::class, 'toggle']);
    Route::get('/gamification/all', [GamificationController::class, 'all']);
    Route::get('/gamification/daily-quests', [GamificationController::class, 'dailyQuests']);
    Route::post('/gamification/daily-quests/{id}/claim', [GamificationController::class, 'claimDailyQuest']);
    Route::get('/gamification/achievements', [GamificationController::class, 'achievements']);
    Route::post('/gamification/achievements/{id}/claim', [GamificationController::class, 'claimAchievement']);
    Route::post('/gamification/ping-session', [GamificationController::class, 'pingSession']);
    Route::post('/gamification/news/{id}/read', [GamificationController::class, 'readNews']);
    Route::post('/gamification/log-advanced-search', [GamificationController::class, 'logAdvancedSearch']);
    Route::post('/gamification/product-view/{id}', [GamificationController::class, 'logProductView'])->whereNumber('id');

    // Магазин аксессуаров
    Route::prefix('accessories')->group(function () {
        Route::get('/', [AccessoryController::class, 'index']);
        Route::get('/profile', [AccessoryController::class, 'profile']);
        Route::post('/{id}/purchase', [AccessoryController::class, 'purchase']);
        Route::post('/{id}/equip', [AccessoryController::class, 'equip']);
        Route::delete('/unequip/{slot}', [AccessoryController::class, 'unequip']);
    });

    Route::prefix('admin')->group(function () {
        Route::get('/b2/check', [AdminConfigController::class, 'checkB2Config']);
        Route::post('/b2/clear-cache', [AdminConfigController::class, 'clearConfig']);
        Route::post('/b2/setup-cors', [AdminCorsController::class, 'setupB2Cors']);
        
        // Управление аксессуарами
        Route::get('/accessories', [AdminAccessoryController::class, 'index']);
        Route::post('/accessories', [AdminAccessoryController::class, 'store']);
        Route::get('/accessories/{id}', [AdminAccessoryController::class, 'show']);  // Добавлен маршрут для получения одного аксессуара
        Route::put('/accessories/{id}', [AdminAccessoryController::class, 'update']);
        Route::delete('/accessories/{id}', [AdminAccessoryController::class, 'destroy']);
        Route::post('/accessories/bulk-import', [AdminAccessoryController::class, 'bulkImport']);
        
        Route::get('/products', [AdminController::class, 'products']);
        Route::get('/products/{id}', [AdminController::class, 'product']);
        Route::post('/products/b2/presign-upload', [AdminController::class, 'presignProductDownload']);
        Route::post('/products', [AdminController::class, 'storeProduct']);
        Route::put('/products/{id}', [AdminController::class, 'updateProduct']);
        Route::delete('/products/{id}', [AdminController::class, 'destroyProduct']);
        Route::post('/products/{id}/restore', [AdminController::class, 'restoreProduct']);
        Route::post('/products/b2/upload', [AdminController::class, 'uploadInstallerToB2']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::post('/users/{id}/role', [AdminController::class, 'updateUserRole']);
        Route::delete('/users/{id}', [AdminController::class, 'destroyUser']);
        Route::get('/reviews', [AdminController::class, 'reviews']);
        Route::post('/reviews/{id}/status', [AdminController::class, 'updateReviewStatus']);
        Route::delete('/reviews/{id}', [AdminController::class, 'destroyReview']);
        Route::get('/news', [AdminController::class, 'newsList']);
        Route::post('/news', [AdminController::class, 'storeNews']);
        Route::put('/news/{id}', [AdminController::class, 'updateNews']);
        Route::post('/news/{id}/toggle', [AdminController::class, 'toggleNews']);
        Route::delete('/news/{id}', [AdminController::class, 'destroyNews']);
        Route::get('/gamification/metrics', [AdminGamificationController::class, 'metrics']);
        Route::get('/gamification/metrics-with-labels', [AdminGamificationController::class, 'metricsWithLabels']);
        Route::get('/daily-quests', [AdminGamificationController::class, 'dailyQuests']);
        Route::post('/daily-quests', [AdminGamificationController::class, 'storeDailyQuest']);
        Route::put('/daily-quests/{id}', [AdminGamificationController::class, 'updateDailyQuest']);
        Route::delete('/daily-quests/{id}', [AdminGamificationController::class, 'destroyDailyQuest']);
        Route::get('/achievements', [AdminGamificationController::class, 'achievements']);
        Route::post('/achievements', [AdminGamificationController::class, 'storeAchievement']);
        Route::put('/achievements/{id}', [AdminGamificationController::class, 'updateAchievement']);
        Route::delete('/achievements/{id}', [AdminGamificationController::class, 'destroyAchievement']);
    });
});

Route::get('/b2-check', [AdminConfigController::class, 'publicCheckB2Config'])->withoutMiddleware($publicWithoutSession);

Route::post('/password/reset', [AuthController::class, 'passwordReset'])->withoutMiddleware($publicWithoutSession);
Route::post('/password/reset/confirm', [AuthController::class, 'resetPassword'])->withoutMiddleware($publicWithoutSession);

Route::get('/b2-download/{key}', [B2DownloadProxyController::class, 'download'])
    ->where('key', '.*')
    ->withoutMiddleware($publicWithoutSession)
    ->name('b2-download');