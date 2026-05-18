<?php

use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Controllers\CsrfCookieController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// До catch-all: иначе на Beget /sanctum/csrf-cookie → view('app') → 500
Route::get('/sanctum/csrf-cookie', [CsrfCookieController::class, 'show']);

// Именованный маршрут для Laravel Password Reset (требуется для Password::broker())
Route::get('/password/reset/{token}', function ($token) {
    $email = request()->query('email', '');
    $url = config('app.frontend_url') . '/password/reset/confirm?token=' . $token;
    if ($email) {
        $url .= '&email=' . urlencode($email);
    }
    return redirect()->away($url);
})->name('password.reset');

// Popup загрузка аватара (обход Vercel лимита ~4.5 МБ для GIF)
Route::get('/avatar-upload', [App\Http\Controllers\UserController::class, 'avatarUploadPage']);

// Admin routes for filters
Route::prefix('admin')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/filters', [App\Http\Controllers\Admin\FilterController::class, 'index'])->name('admin.filters.index');
    Route::get('/filters/create', [App\Http\Controllers\Admin\FilterController::class, 'create'])->name('admin.filters.create');
    Route::post('/filters', [App\Http\Controllers\Admin\FilterController::class, 'store'])->name('admin.filters.store');
    Route::get('/filters/{id}/edit', [App\Http\Controllers\Admin\FilterController::class, 'edit'])->name('admin.filters.edit');
    Route::put('/filters/{id}', [App\Http\Controllers\Admin\FilterController::class, 'update'])->name('admin.filters.update');
    Route::delete('/filters/{id}', [App\Http\Controllers\Admin\FilterController::class, 'destroy'])->name('admin.filters.destroy');
});

// Не захватывать /api/* — иначе отсутствующий метод API маскируется как 405 на этом GET‑маршруте.
Route::get('/{any}', function () {
    return view('app');
})->where('any', '^(?!sanctum(?:/|$))(?!api(?:/|$)).*');