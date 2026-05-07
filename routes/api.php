<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\SocialAuthController;

// Auth
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// VK OAuth
Route::get('/auth/vk', [SocialAuthController::class, 'redirectToVk']);
Route::get('/auth/vk/callback', [SocialAuthController::class, 'handleVkCallback']);

// Products (public)
Route::get('/products/count', [AdminController::class, 'productsCount']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::get('/products/{id}/reviews', [ReviewController::class, 'index']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [UserController::class, 'show']);
    Route::post('/logout', [UserController::class, 'logout']);

    // Library
    Route::get('/user/library', [LibraryController::class, 'index']);
    Route::post('/library', [LibraryController::class, 'store']);

    // Checkout
    Route::post('/checkout', [CheckoutController::class, 'checkout']);

    // Reviews
    Route::post('/products/{id}/reviews', [ReviewController::class, 'store']);
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);

    // Favorites
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::get('/favorites/ids', [FavoriteController::class, 'ids']);
    Route::post('/favorites/toggle', [FavoriteController::class, 'toggle']);

    // Admin routes
    Route::prefix('admin')->group(function () {
        // Products
        Route::get('/products', [AdminController::class, 'products']);
        Route::post('/products', [AdminController::class, 'storeProduct']);
        Route::delete('/products/{id}', [AdminController::class, 'destroyProduct']);
        Route::post('/products/{id}/restore', [AdminController::class, 'restoreProduct']);

        // Users
        Route::get('/users', [AdminController::class, 'users']);
        Route::put('/users/{id}/role', [AdminController::class, 'updateUserRole']);
        Route::delete('/users/{id}', [AdminController::class, 'destroyUser']);

        // Reviews
        Route::get('/reviews', [AdminController::class, 'reviews']);
        Route::put('/reviews/{id}/status', [AdminController::class, 'updateReviewStatus']);
        Route::delete('/reviews/{id}', [AdminController::class, 'destroyReview']);
    });
});
