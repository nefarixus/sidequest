<?php

namespace App\Observers;

use App\Models\Favorite;
use Illuminate\Support\Facades\Cache;

class FavoriteObserver
{
    /**
     * Handle the Favorite "created" event.
     * Clear cache when user adds to favorites
     */
    public function created(Favorite $favorite): void
    {
        $this->clearUserMetricsCache($favorite->user_id);
    }

    /**
     * Handle the Favorite "deleted" event.
     * Clear cache when user removes from favorites
     */
    public function deleted(Favorite $favorite): void
    {
        $this->clearUserMetricsCache($favorite->user_id);
    }

    protected function clearUserMetricsCache(int $userId): void
    {
        Cache::forget("gamification:metrics:{$userId}");
        Cache::forget("gamification:all:{$userId}");
    }
}