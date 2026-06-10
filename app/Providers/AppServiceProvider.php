<?php

namespace App\Providers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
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
        // PostgreSQL + DB_EMULATE_PREPARES: where('col', true) → «boolean = integer».
        Builder::macro('whereBool', function (string $column, bool $value = true) {
            $wrapped = $this->grammar->wrap($column);

            return $this->whereRaw($value ? "{$wrapped} IS TRUE" : "{$wrapped} IS FALSE");
        });

        $appUrl = config('app.url');
        if ($appUrl) {
            URL::forceRootUrl($appUrl);
            if (str_starts_with($appUrl, 'https://')) {
                URL::forceScheme('https');
            }
        }

        // Beget за прокси Vercel: HTTPS для session/CSRF cookies
        if ($this->app->runningInConsole() === false) {
            $request = $this->app->make(Request::class);
            if ($request->header('X-Forwarded-Proto') === 'https') {
                URL::forceScheme('https');
            }
        }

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
