<?php

namespace App\Services\Payment;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Cổng thanh toán GIẢ LẬP — dùng khi chưa cắm khóa thật (VNPay/Momo/ZaloPay).
 * Chuyển khách sang một trang thanh toán mô phỏng cho phép "thành công/thất bại".
 */
class MockGateway implements PaymentGateway
{
    public function __construct(private string $label = 'Cổng thanh toán (mô phỏng)')
    {
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function pay(Order $order): string
    {
        return route('payment.mock', $order->order_number);
    }

    public function handleReturn(Request $request): PaymentResult
    {
        $success = $request->input('status') === 'success';

        return new PaymentResult(
            orderNumber: (string) $request->input('order_number'),
            success: $success,
            transactionId: $success ? 'MOCK-' . Str::upper(Str::random(10)) : null,
            message: $success ? 'Thanh toán thành công (mô phỏng)' : 'Thanh toán bị hủy',
        );
    }
}
