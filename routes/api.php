<?php

use Illuminate\Support\Facades\Route;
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

// CSRF (для Vercel SPA; /sanctum/csrf-cookie на Beget может давать 500 из-за web catch-all)
Route::get('/csrf-cookie', [CsrfCookieController::class, 'show']);

// Auth
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// VK OAuth
Route::get('/auth/vk', [SocialAuthController::class, 'redirectToVk']);
Route::get('/auth/vk/callback', [SocialAuthController::class, 'handleVkCallback']);

// Setup (one-time: create new tables + seed categories on Supabase)
Route::get('/setup', [SetupController::class, 'run']);

// Categories (public)
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{slug}', [CategoryController::class, 'show']);

// Tags (public)
Route::get('/tags', [TagController::class, 'index']);
Route::get('/tags/{slug}', [TagController::class, 'show']);

// Stored images (public, short URLs for blob: references)
Route::get('/images/{id}', [ImageController::class, 'show'])->whereNumber('id');

// News (public)
Route::get('/news/latest', [NewsController::class, 'latest']);
Route::get('/news', [NewsController::class, 'index']);
Route::get('/news/{slug}', [NewsController::class, 'show']);

// Products (public)
Route::get('/products/count', [AdminController::class, 'productsCount']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::get('/products/{id}/reviews', [ReviewController::class, 'index']);
Route::get('/products/{id}/similar', [ProductController::class, 'similar']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [UserController::class, 'show']);
    Route::post('/user/profile', [UserController::class, 'updateProfile']);
    Route::post('/user/avatar', [UserController::class, 'updateAvatar']);
    Route::post('/logout', [UserController::class, 'logout']);

    // Orders
    Route::get('/user/orders', [UserController::class, 'orders']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);

    // Library
    Route::get('/user/library', [LibraryController::class, 'index']);
    Route::post('/library', [LibraryController::class, 'store']);
    Route::get('/products/{id}/download', [ProductController::class, 'download'])->whereNumber('id');

    // Checkout
    Route::post('/checkout', [CheckoutController::class, 'checkout']);

    // Reviews
    Route::post('/products/{id}/reviews', [ReviewController::class, 'store']);
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);

    // Favorites
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::get('/favorites/ids', [FavoriteController::class, 'ids']);
    Route::post('/favorites/toggle', [FavoriteController::class, 'toggle']);

    // Gamification
    Route::get('/gamification/all', [GamificationController::class, 'all']);
    Route::get('/gamification/daily-quests', [GamificationController::class, 'dailyQuests']);
    Route::post('/gamification/daily-quests/{id}/claim', [GamificationController::class, 'claimDailyQuest']);
    Route::get('/gamification/achievements', [GamificationController::class, 'achievements']);
    Route::post('/gamification/achievements/{id}/claim', [GamificationController::class, 'claimAchievement']);
    Route::post('/gamification/ping-session', [GamificationController::class, 'pingSession']);
    Route::post('/gamification/news/{id}/read', [GamificationController::class, 'readNews']);
    Route::post('/gamification/log-advanced-search', [GamificationController::class, 'logAdvancedSearch']);

    // Admin routes
    Route::prefix('admin')->group(function () {
        // Products
        Route::get('/products', [AdminController::class, 'products']);
        Route::post('/products', [AdminController::class, 'storeProduct']);
        Route::delete('/products/{id}', [AdminController::class, 'destroyProduct']);
        Route::post('/products/{id}/restore', [AdminController::class, 'restoreProduct']);

        // Users
        Route::get('/users', [AdminController::class, 'users']);
        Route::post('/users/{id}/role', [AdminController::class, 'updateUserRole']);
        Route::delete('/users/{id}', [AdminController::class, 'destroyUser']);

        // Reviews
        Route::get('/reviews', [AdminController::class, 'reviews']);
        Route::post('/reviews/{id}/status', [AdminController::class, 'updateReviewStatus']);
        Route::delete('/reviews/{id}', [AdminController::class, 'destroyReview']);

        // News
        Route::get('/news', [AdminController::class, 'newsList']);
        Route::post('/news', [AdminController::class, 'storeNews']);
        Route::post('/news/{id}/toggle', [AdminController::class, 'toggleNews']);
        Route::delete('/news/{id}', [AdminController::class, 'destroyNews']);

        // Gamification (quests & achievements)
        Route::get('/gamification/metrics', [AdminGamificationController::class, 'metrics']);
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