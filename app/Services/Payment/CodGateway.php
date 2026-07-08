<?php

namespace App\Services\Payment;

use App\Models\Order;
use Illuminate\Http\Request;

/** Thanh toán khi nhận hàng — không cần chuyển hướng. */
class CodGateway implements PaymentGateway
{
    public function isOnline(): bool
    {
        return false;
    }

    public function pay(Order $order): string
    {
        return route('shop.order.success', $order->order_number);
    }

    public function handleReturn(Request $request): PaymentResult
    {
        return new PaymentResult($request->input('order_number', ''), true);
    }
}
