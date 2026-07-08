<?php

namespace App\Services\Shipping;

use App\Models\Order;
use Illuminate\Support\Str;

/** Adapter Giao Hàng Tiết Kiệm (GHTK). Bản mô phỏng khi chưa có GHTK_TOKEN. */
class GhtkCarrier implements ShippingCarrier
{
    public function code(): string
    {
        return 'ghtk';
    }

    public function name(): string
    {
        return 'Giao Hàng Tiết Kiệm (GHTK)';
    }

    public function createShipment(Order $order): string
    {
        if (! empty(config('services.ghtk.token'))) {
            // TODO: gọi API thật POST /services/shipment/order của GHTK.
        }

        return 'GHTK' . now()->format('ymd') . Str::upper(Str::random(6));
    }

    public function trackingUrl(string $trackingCode): string
    {
        return 'https://i.ghtk.vn/' . $trackingCode;
    }
}
