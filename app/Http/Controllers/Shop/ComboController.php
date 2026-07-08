<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Combo;
use App\Services\CartService;

class ComboController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    public function index()
    {
        $combos = Combo::active()->with(['items.product', 'items.variant'])->latest()->get();

        return view('shop.combo.index', compact('combos'));
    }

    public function show(Combo $combo)
    {
        abort_unless($combo->is_active, 404);
        $combo->load(['items.product.variants', 'items.variant']);

        return view('shop.combo.show', compact('combo'));
    }

    public function addToCart(Combo $combo)
    {
        abort_unless($combo->is_active, 404);
        $combo->load(['items.product', 'items.variant']);

        if (! $combo->in_stock) {
            return back()->with('error', 'Combo hiện không đủ hàng.');
        }

        $this->cart->addCombo($combo);

        return redirect()->route('shop.cart')->with('success', 'Đã thêm combo vào giỏ hàng.');
    }
}
