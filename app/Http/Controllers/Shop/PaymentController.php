<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payment\PaymentManager;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentManager $payments)
    {
    }

    /** Trang thanh toán mô phỏng. */
    public function mock(string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        if ($order->payment_status === 'paid') {
            return redirect()->route('shop.order.success', $order->order_number);
        }

        return view('shop.payment-mock', compact('order'));
    }

    /** Xác nhận kết quả từ trang mô phỏng. */
    public function mockConfirm(Request $request, string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $request->merge(['order_number' => $orderNumber]);

        $result = $this->payments->gateway('mock')->handleReturn($request);
        $this->payments->applyResult($order, $result);

        if ($result->success) {
            return redirect()->route('shop.order.success', $order->order_number)
                ->with('success', 'Thanh toán thành công!');
        }

        return redirect()->route('shop.order.success', $order->order_number)
            ->with('error', 'Thanh toán chưa hoàn tất. Bạn có thể thử lại.');
    }

    /** Xử lý redirect trả về từ cổng thật (VNPay...). */
    public function return(Request $request, string $gateway)
    {
        $result = $this->payments->gateway($gateway)->handleReturn($request);
        $order = Order::where('order_number', $result->orderNumber)->firstOrFail();

        $this->payments->applyResult($order, $result);

        return redirect()->route('shop.order.success', $order->order_number)
            ->with($result->success ? 'success' : 'error',
                $result->success ? 'Thanh toán thành công!' : ($result->message ?? 'Thanh toán thất bại.'));
    }
}
