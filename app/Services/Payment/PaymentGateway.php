<?php

namespace App\Services\Payment;

use App\Models\Order;
use Illuminate\Http\Request;

interface PaymentGateway
{
    /** Cổng thanh toán trực tuyến (cần chuyển hướng) hay không (COD). */
    public function isOnline(): bool;

    /** Trả về URL để chuyển hướng khách sang trang thanh toán. */
    public function pay(Order $order): string;

    /** Xử lý phản hồi/redirect từ cổng thanh toán. */
    public function handleReturn(Request $request): PaymentResult;
}
