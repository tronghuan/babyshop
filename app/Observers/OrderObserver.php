<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\LoyaltyService;

class OrderObserver
{
    public function __construct(private LoyaltyService $loyalty)
    {
    }

    /** Cộng điểm thưởng khi đơn hoàn tất giao. */
    public function updated(Order $order): void
    {
        if ($order->wasChanged('status') && $order->status === 'delivered') {
            $this->loyalty->awardForOrder($order);
        }
    }
}
