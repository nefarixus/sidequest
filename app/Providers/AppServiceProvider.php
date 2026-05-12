<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Vite::createAssetPathsUsing(function (string $path, ?bool $secure): string {
            return '/' . ltrim($path, '/');
        });

        // Register gamification observers
        if (class_exists('\App\Models\UserProduct')) {
            \App\Models\UserProduct::observe(\App\Observers\UserProductObserver::class);
        }
        
        if (class_exists('\App\Models\Order')) {
            \App\Models\Order::observe(\App\Observers\OrderObserver::class);
        }
        
        if (class_exists('\App\Models\Review')) {
            \App\Models\Review::observe(\App\Observers\ReviewObserver::class);
        }
        
        if (class_exists('\App\Models\Favorite')) {
            \App\Models\Favorite::observe(\App\Observers\FavoriteObserver::class);
        }
    }
}
