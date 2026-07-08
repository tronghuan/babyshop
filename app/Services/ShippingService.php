<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\ShippingMethod;

/**
 * Tính phí vận chuyển (bản MVP: theo phương thức + nội/ngoại thành).
 * Giai đoạn 6 sẽ thay bằng tích hợp GHN/GHTK/Viettel Post thực tế.
 */
class ShippingService
{
    /** Các tỉnh/thành nội thành lớn được freeship ngưỡng thấp hơn (ví dụ minh hoạ). */
    protected array $majorCities = ['Hà Nội', 'Hồ Chí Minh', 'TP Hồ Chí Minh', 'TP. Hồ Chí Minh'];

    public function estimate(?ShippingMethod $method, ?string $province, Cart $cart): float
    {
        $base = $method ? (float) $method->base_fee : 30000;

        // Miễn phí ship cho đơn từ 500k
        if ($cart->subtotal >= 500000) {
            return 0;
        }

        // Ngoại thành phụ thu
        $isMajor = $province && in_array(trim($province), $this->majorCities, true);
        if (! $isMajor && $province) {
            $base += 15000;
        }

        return $base;
    }
}
