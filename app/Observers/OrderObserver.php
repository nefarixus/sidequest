<?php

namespace App\Observers;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;

class OrderObserver
{
    /**
     * Handle the Order "created" event.
     * Clear cache when user creates an order
     */
    public function created(Order $order): void
    {
        $this->clearUserMetricsCache($order->user_id);
    }

    protected function clearUserMetricsCache(int $userId): void
    {
        Cache::forget("gamification:metrics:{$userId}");
        Cache::forget("gamification:all:{$userId}");
    }
}