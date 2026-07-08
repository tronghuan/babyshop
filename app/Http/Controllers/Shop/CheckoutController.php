<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use App\Models\Order;
use App\Models\ShippingMethod;
use App\Services\CartPricingService;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\Payment\PaymentManager;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cart,
        private OrderService $orders,
        private ShippingService $shipping,
        private CartPricingService $pricing,
        private PaymentManager $payments,
    ) {
    }

    public function index()
    {
        $cart = $this->cart->current();
        $cart->load('items.product', 'items.variant');

        if ($cart->items->isEmpty()) {
            return redirect()->route('shop.cart')->with('error', 'Giỏ hàng đang trống.');
        }

        $shippingMethods = ShippingMethod::active()->orderBy('sort_order')->get();
        $method = $shippingMethods->first();
        $shippingFee = $this->shipping->estimate($method, null, $cart);

        $pricing = $this->pricing->price(
            $cart, $shippingFee,
            session('checkout_coupon'), session('checkout_gift_card'), Auth::id(), (int) session('checkout_points', 0),
        );

        return view('shop.checkout', [
            'cart' => $cart,
            'shippingMethods' => $shippingMethods,
            'addresses' => Auth::check() ? Auth::user()->addresses : collect(),
            'paymentMethods' => Order::PAYMENT_METHODS,
            'pricing' => $pricing,
            'pointsBalance' => Auth::check() ? Auth::user()->points_balance : 0,
        ]);
    }

    public function store(Request $request)
    {
        $cart = $this->cart->current();
        $cart->load('items.product', 'items.variant');

        if ($cart->items->isEmpty()) {
            return redirect()->route('shop.cart')->with('error', 'Giỏ hàng đang trống.');
        }

        $data = $request->validate([
            'customer_name'  => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'province'       => ['required', 'string', 'max:255'],
            'district'       => ['required', 'string', 'max:255'],
            'ward'           => ['required', 'string', 'max:255'],
            'address_line'   => ['required', 'string', 'max:255'],
            'note'           => ['nullable', 'string', 'max:1000'],
            'shipping_method_id' => ['nullable', 'exists:shipping_methods,id'],
            'payment_method' => ['required', 'in:' . implode(',', array_keys(Order::PAYMENT_METHODS))],
        ]);

        $method = $data['shipping_method_id'] ?? null
            ? ShippingMethod::find($data['shipping_method_id'])
            : null;

        $shippingFee = $this->shipping->estimate($method, $data['province'], $cart);

        // Tính lại toàn bộ ở phía server (không tin dữ liệu client)
        $pricing = $this->pricing->price(
            $cart, $shippingFee,
            session('checkout_coupon'), session('checkout_gift_card'), Auth::id(), (int) session('checkout_points', 0),
        );

        $affiliate = $this->resolveAffiliate();

        $order = $this->orders->createFromCart($cart, [
            ...$data,
            'shipping_method' => $method?->name,
            'shipping_fee'    => $pricing['shipping_fee'],
            'discount'        => $pricing['discount'],
            'promotion_id'    => $pricing['coupon']?->id
                ?? $pricing['applied_promotions']->first()?->id,
            'coupon_code'     => $pricing['coupon']?->code,
            'gift_card_amount' => $pricing['gift_card_amount'],
            'gift_card_id'    => $pricing['gift_card']?->id,
            'affiliate_id'    => $affiliate?->id,
            'loyalty_discount' => $pricing['loyalty_discount'],
            'points_redeemed' => $pricing['points_redeemed'],
        ], Auth::id());

        // Dọn session khuyến mãi
        session()->forget(['checkout_coupon', 'checkout_gift_card', 'checkout_points', 'affiliate_ref']);

        // Chuyển sang cổng thanh toán nếu là thanh toán trực tuyến
        $gateway = $this->payments->for($order->payment_method);

        return redirect()->away($gateway->pay($order));
    }

    /** Áp mã giảm giá (lưu vào session, kiểm tra hợp lệ). */
    public function applyCoupon(Request $request)
    {
        $code = trim((string) $request->input('coupon_code'));
        if ($code === '') {
            session()->forget('checkout_coupon');
            return back();
        }

        $cart = $this->cart->current();
        $result = $this->pricing->price($cart, 0, $code, null, Auth::id());

        if ($result['coupon_error']) {
            session()->forget('checkout_coupon');
            return back()->with('error', $result['coupon_error']);
        }

        session(['checkout_coupon' => $code]);
        return back()->with('success', 'Đã áp dụng mã giảm giá.');
    }

    public function removeCoupon()
    {
        session()->forget('checkout_coupon');
        return back()->with('success', 'Đã gỡ mã giảm giá.');
    }

    public function applyGiftCard(Request $request)
    {
        $code = trim((string) $request->input('gift_card_code'));
        if ($code === '') {
            session()->forget('checkout_gift_card');
            return back();
        }

        $cart = $this->cart->current();
        $result = $this->pricing->price($cart, 0, null, $code, Auth::id());

        if ($result['gift_card_error']) {
            session()->forget('checkout_gift_card');
            return back()->with('error', $result['gift_card_error']);
        }

        session(['checkout_gift_card' => $code]);
        return back()->with('success', 'Đã áp dụng thẻ quà tặng.');
    }

    public function removeGiftCard()
    {
        session()->forget('checkout_gift_card');
        return back()->with('success', 'Đã gỡ thẻ quà tặng.');
    }

    public function applyPoints(Request $request)
    {
        $points = (int) $request->input('points', 0);
        if ($points <= 0 || ! Auth::check()) {
            session()->forget('checkout_points');
            return back();
        }
        session(['checkout_points' => min($points, Auth::user()->points_balance)]);
        return back()->with('success', 'Đã áp dụng điểm thưởng.');
    }

    public function removePoints()
    {
        session()->forget('checkout_points');
        return back()->with('success', 'Đã gỡ điểm thưởng.');
    }

    /** Ước tính phí ship + tính lại tổng (AJAX). */
    public function estimateShipping(Request $request)
    {
        $cart = $this->cart->current();
        $method = $request->filled('shipping_method_id')
            ? ShippingMethod::find($request->input('shipping_method_id'))
            : null;
        $shippingFee = $this->shipping->estimate($method, $request->input('province'), $cart);

        $p = $this->pricing->price(
            $cart, $shippingFee,
            session('checkout_coupon'), session('checkout_gift_card'), Auth::id(), (int) session('checkout_points', 0),
        );

        return response()->json([
            'shipping_fee' => $p['shipping_fee'],
            'shipping_fee_formatted' => $p['free_shipping'] ? 'Miễn phí' : $this->vnd($p['shipping_fee']),
            'discount' => $p['discount'],
            'discount_formatted' => $this->vnd($p['discount']),
            'gift_card_amount' => $p['gift_card_amount'],
            'gift_card_formatted' => $this->vnd($p['gift_card_amount']),
            'loyalty_discount' => $p['loyalty_discount'],
            'loyalty_formatted' => $this->vnd($p['loyalty_discount']),
            'total' => $p['total'],
            'total_formatted' => $this->vnd($p['total']),
        ]);
    }

    public function success(string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->with('items')->firstOrFail();

        if ($order->user_id && Auth::id() !== $order->user_id) {
            abort(403);
        }

        return view('shop.order-success', compact('order'));
    }

    /** Affiliate được gắn từ ?ref=CODE (lưu ở session), không tính người mua tự giới thiệu. */
    private function resolveAffiliate(): ?Affiliate
    {
        $code = session('affiliate_ref');
        if (! $code) {
            return null;
        }
        $affiliate = Affiliate::where('code', $code)->where('is_active', true)->first();
        if ($affiliate && $affiliate->user_id === Auth::id()) {
            return null;
        }
        return $affiliate;
    }

    private function vnd(float $n): string
    {
        return number_format($n, 0, ',', '.') . ' ₫';
    }
}
