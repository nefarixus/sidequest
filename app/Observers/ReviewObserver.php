<?php

namespace App\Observers;

use App\Models\Review;
use Illuminate\Support\Facades\Cache;

class ReviewObserver
{
    /**
     * Handle the Review "created" event.
     * Clear cache when user creates a review
     */
    public function created(Review $review): void
    {
        $this->clearUserMetricsCache($review->user_id);
    }

    /**
     * Handle the Review "updated" event.
     * Clear cache when user updates a review
     */
    public function updated(Review $review): void
    {
        $this->clearUserMetricsCache($review->user_id);
    }

    /**
     * Handle the Review "deleted" event.
     * Clear cache when user deletes a review
     */
    public function deleted(Review $review): void
    {
        $this->clearUserMetricsCache($review->user_id);
    }

    protected function clearUserMetricsCache(int $userId): void
    {
        Cache::forget("gamification:metrics:{$userId}");
        Cache::forget("gamification:all:{$userId}");
    }
}