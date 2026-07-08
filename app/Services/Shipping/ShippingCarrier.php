<?php

namespace App\Services\Shipping;

use App\Models\Order;

interface ShippingCarrier
{
    public function code(): string;

    public function name(): string;

    /** Tạo vận đơn, trả về mã vận đơn (tracking code). */
    public function createShipment(Order $order): string;

    /** Link tra cứu vận đơn. */
    public function trackingUrl(string $trackingCode): string;
}
