<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\FlashSale;

class FlashSaleController extends Controller
{
    public function index()
    {
        $flashSale = FlashSale::running()
            ->with(['items' => fn ($q) => $q->whereNull('product_variant_id'),
                'items.product.variants', 'items.product.activeFlashItems'])
            ->orderBy('ends_at')
            ->first();

        return view('shop.flash-sale', [
            'flashSale' => $flashSale,
            'items' => $flashSale?->items ?? collect(),
        ]);
    }
}
