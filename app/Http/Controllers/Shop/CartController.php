<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    public function index()
    {
        $cart = $this->cart->current();
        $cart->load('items.product.images', 'items.variant');

        return view('shop.cart', compact('cart'));
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'variant_id' => ['nullable', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
        ]);

        $product = Product::active()->findOrFail($data['product_id']);
        $variant = null;

        if (! empty($data['variant_id'])) {
            $variant = ProductVariant::where('product_id', $product->id)->findOrFail($data['variant_id']);
        } elseif ($product->variants()->where('is_active', true)->exists()) {
            return back()->with('error', 'Vui lòng chọn phân loại sản phẩm.');
        }

        // Kiểm tra tồn kho
        if ($variant && $variant->stock < ($data['quantity'] ?? 1)) {
            return back()->with('error', 'Sản phẩm không đủ số lượng trong kho.');
        }

        $this->cart->add($product, $variant, $data['quantity'] ?? 1);

        if ($request->expectsJson()) {
            return response()->json($this->miniPayload());
        }

        return back()->with('success', 'Đã thêm vào giỏ hàng.');
    }

    public function update(Request $request, CartItem $item)
    {
        $this->authorizeItem($item);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0']]);

        $this->cart->updateQuantity($item, $data['quantity']);

        if ($request->expectsJson()) {
            return response()->json($this->miniPayload());
        }

        return back()->with('success', 'Đã cập nhật giỏ hàng.');
    }

    public function remove(Request $request, CartItem $item)
    {
        $this->authorizeItem($item);
        $this->cart->remove($item);

        if ($request->expectsJson()) {
            return response()->json($this->miniPayload());
        }

        return back()->with('success', 'Đã xóa sản phẩm khỏi giỏ.');
    }

    /** Dữ liệu mini-cart cho Alpine (header). */
    public function mini()
    {
        return response()->json($this->miniPayload());
    }

    private function miniPayload(): array
    {
        $cart = $this->cart->current();
        $cart->load('items.product', 'items.variant');

        return [
            'count' => $cart->item_count,
            'subtotal' => $cart->subtotal,
            'subtotal_formatted' => number_format($cart->subtotal, 0, ',', '.') . ' ₫',
            'items' => $cart->items->map(fn (CartItem $i) => [
                'id' => $i->id,
                'name' => $i->product?->name,
                'variant' => $i->variant?->name,
                'quantity' => $i->quantity,
                'price_formatted' => number_format($i->price, 0, ',', '.') . ' ₫',
                'image' => $i->product?->cover_image ? asset('storage/' . $i->product->cover_image) : null,
                'url' => $i->product ? route('shop.product', $i->product->slug) : '#',
            ]),
        ];
    }

    /** Đảm bảo item thuộc giỏ hiện tại. */
    private function authorizeItem(CartItem $item): void
    {
        abort_unless($item->cart_id === $this->cart->current()->id, 403);
    }
}
