<?php

namespace App\Services\Shipping;

use App\Models\Order;
use Illuminate\Support\Str;

/**
 * Adapter Giao Hàng Nhanh (GHN). Bản mô phỏng khi chưa có GHN_TOKEN.
 * Có khóa thật → gọi API tạo đơn của GHN (điền ở phần đánh dấu TODO).
 */
class GhnCarrier implements ShippingCarrier
{
    public function code(): string
    {
        return 'ghn';
    }

    public function name(): string
    {
        return 'Giao Hàng Nhanh (GHN)';
    }

    public function createShipment(Order $order): string
    {
        if (! empty(config('services.ghn.token'))) {
            // TODO: gọi API thật POST /shipping-order/create của GHN, trả order_code.
        }

        // Mô phỏng: sinh mã vận đơn
        return 'GHN' . now()->format('ymd') . Str::upper(Str::random(6));
    }

    public function trackingUrl(string $trackingCode): string
    {
        return 'https://donhang.ghn.vn/?order_code=' . $trackingCode;
    }
}
