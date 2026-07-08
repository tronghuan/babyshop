<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Combo;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Auth;

class CartService
{
    /** Lấy (hoặc tạo) giỏ hàng hiện tại theo user đăng nhập hoặc session khách vãng lai. */
    public function current(): Cart
    {
        if (Auth::check()) {
            return Cart::firstOrCreate(['user_id' => Auth::id()]);
        }

        $sessionId = session()->getId();
        return Cart::firstOrCreate(['session_id' => $sessionId, 'user_id' => null]);
    }

    /** Thêm sản phẩm (kèm biến thể nếu có) vào giỏ. */
    public function add(Product $product, ?ProductVariant $variant, int $quantity = 1): CartItem
    {
        $quantity = max(1, $quantity);
        $cart = $this->current();
        $price = $variant?->effective_price ?? $product->effective_price;

        $item = $cart->items()
            ->where('product_id', $product->id)
            ->where('product_variant_id', $variant?->id)
            ->first();

        if ($item) {
            $item->quantity += $quantity;
            $item->price = $price; // cập nhật giá mới nhất
            $item->save();
        } else {
            $item = $cart->items()->create([
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => $quantity,
                'price' => $price,
            ]);
        }

        return $item;
    }

    /**
     * Thêm một combo vào giỏ: mỗi sản phẩm trong combo trở thành một dòng giỏ,
     * giá được phân bổ theo tỉ lệ sao cho tổng bằng giá combo.
     */
    public function addCombo(Combo $combo): void
    {
        $combo->loadMissing('items.product', 'items.variant');
        $original = $combo->original_price;
        $ratio = $original > 0 ? ((float) $combo->combo_price / $original) : 1;

        foreach ($combo->items as $ci) {
            if (! $ci->product) {
                continue;
            }
            $base = $ci->variant?->effective_price ?? $ci->product->effective_price;
            $comboPrice = round($base * $ratio, 2);

            $cart = $this->current();
            $existing = $cart->items()
                ->where('product_id', $ci->product_id)
                ->where('product_variant_id', $ci->product_variant_id)
                ->first();

            if ($existing) {
                $existing->increment('quantity', $ci->quantity);
            } else {
                $cart->items()->create([
                    'product_id' => $ci->product_id,
                    'product_variant_id' => $ci->product_variant_id,
                    'quantity' => $ci->quantity,
                    'price' => $comboPrice,
                ]);
            }
        }
    }

    public function updateQuantity(CartItem $item, int $quantity): void
    {
        if ($quantity <= 0) {
            $item->delete();
            return;
        }
        $item->update(['quantity' => $quantity]);
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    public function clear(): void
    {
        $this->current()->items()->delete();
    }

    /** Gộp giỏ của khách vãng lai vào giỏ user khi đăng nhập. */
    public function mergeGuestCartInto(int $userId): void
    {
        $sessionId = session()->getId();
        $guestCart = Cart::where('session_id', $sessionId)->whereNull('user_id')->first();
        if (! $guestCart) {
            return;
        }

        $userCart = Cart::firstOrCreate(['user_id' => $userId]);

        foreach ($guestCart->items as $guestItem) {
            $existing = $userCart->items()
                ->where('product_id', $guestItem->product_id)
                ->where('product_variant_id', $guestItem->product_variant_id)
                ->first();

            if ($existing) {
                $existing->increment('quantity', $guestItem->quantity);
            } else {
                $guestItem->cart_id = $userCart->id;
                $guestItem->save();
            }
        }

        $guestCart->delete();
    }
}
