<?php

namespace App\Observers;

use App\Models\UserProduct;
use Illuminate\Support\Facades\Cache;

class UserProductObserver
{
    /**
     * Handle the UserProduct "created" event.
     * Clear cache when user adds a product to library
     */
    public function created(UserProduct $userProduct): void
    {
        $this->clearUserMetricsCache($userProduct->user_id);
    }

    /**
     * Handle the UserProduct "deleted" event.
     * Clear cache when user removes a product from library
     */
    public function deleted(UserProduct $userProduct): void
    {
        $this->clearUserMetricsCache($userProduct->user_id);
    }

    protected function clearUserMetricsCache(int $userId): void
    {
        Cache::forget("gamification:metrics:{$userId}");
        Cache::forget("gamification:all:{$userId}");
    }
}