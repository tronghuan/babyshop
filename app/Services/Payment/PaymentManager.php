<?php

namespace App\Services\Payment;

use App\Models\Order;

class PaymentManager
{
    /** Chọn cổng thanh toán theo phương thức của đơn. */
    public function for(string $method): PaymentGateway
    {
        if ($method === 'cod') {
            return new CodGateway();
        }

        // VNPay thật nếu đã cấu hình (áp cho chuyển khoản/thẻ)
        $vnpay = config('services.vnpay');
        if (in_array($method, ['bank', 'card'], true) && ! empty($vnpay['tmn_code']) && ! empty($vnpay['hash_secret'])) {
            return new VnpayGateway($vnpay['tmn_code'], $vnpay['hash_secret'], $vnpay['url']);
        }

        // Chưa cắm khóa → dùng bản mô phỏng
        return new MockGateway();
    }

    /** Cổng dùng để xử lý callback theo tên gateway. */
    public function gateway(string $gateway): PaymentGateway
    {
        return match ($gateway) {
            'vnpay' => (function () {
                $c = config('services.vnpay');
                return (! empty($c['tmn_code']) && ! empty($c['hash_secret']))
                    ? new VnpayGateway($c['tmn_code'], $c['hash_secret'], $c['url'])
                    : new MockGateway();
            })(),
            default => new MockGateway(),
        };
    }

    /** Áp kết quả thanh toán lên đơn. */
    public function applyResult(Order $order, PaymentResult $result): void
    {
        if ($result->success) {
            $order->update([
                'payment_status' => 'paid',
                'transaction_id' => $result->transactionId,
                'paid_at' => now(),
            ]);
            if ($order->status === 'pending') {
                $order->changeStatus('confirmed', 'Đã thanh toán trực tuyến');
            }
        } else {
            $order->update(['payment_status' => 'failed']);
        }
    }
}
