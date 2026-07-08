<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    /** Lịch sử mua hàng (yêu cầu đăng nhập). */
    public function index()
    {
        $orders = Auth::user()->orders()
            ->withCount('items')
            ->latest()
            ->paginate(10);

        return view('shop.account.orders', compact('orders'));
    }

    public function show(Order $order)
    {
        abort_unless($order->user_id === Auth::id(), 403);
        $order->load('items', 'statusHistories');

        return view('shop.account.order-detail', compact('order'));
    }

    /** Trang tra cứu đơn công khai (guest): nhập mã đơn + SĐT. */
    public function trackForm()
    {
        return view('shop.track');
    }

    public function track(Request $request)
    {
        $data = $request->validate([
            'order_number' => ['required', 'string'],
            'phone' => ['required', 'string'],
        ]);

        $order = Order::where('order_number', $data['order_number'])
            ->where('customer_phone', $data['phone'])
            ->with('items', 'statusHistories')
            ->first();

        if (! $order) {
            return back()->with('error', 'Không tìm thấy đơn hàng khớp mã và số điện thoại.')->withInput();
        }

        return view('shop.track', compact('order'));
    }

    /** Mua lại toàn bộ sản phẩm trong một đơn cũ. */
    public function reorder(Order $order)
    {
        abort_unless($order->user_id === Auth::id(), 403);

        foreach ($order->items as $item) {
            if ($item->product && $item->product->is_active) {
                $variant = $item->variant;
                $this->cart->add($item->product, $variant, $item->quantity);
            }
        }

        return redirect()->route('shop.cart')->with('success', 'Đã thêm lại sản phẩm vào giỏ hàng.');
    }
}
