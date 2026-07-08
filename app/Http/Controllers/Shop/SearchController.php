<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /** Gợi ý autocomplete (JSON) khi khách gõ tìm kiếm. */
    public function autocomplete(Request $request)
    {
        $keyword = trim((string) $request->input('q', ''));
        if (mb_strlen($keyword) < 2) {
            return response()->json(['products' => []]);
        }

        $products = Product::active()
            ->where('name', 'like', "%{$keyword}%")
            ->orderByDesc('view_count')
            ->take(6)
            ->get(['id', 'name', 'slug', 'cover_image', 'price', 'sale_price']);

        return response()->json([
            'products' => $products->map(fn (Product $p) => [
                'name' => $p->name,
                'url' => route('shop.product', $p->slug),
                'image' => $p->cover_image ? asset('storage/' . $p->cover_image) : null,
                'price' => $p->effective_price,
                'price_formatted' => number_format($p->effective_price, 0, ',', '.') . ' ₫',
            ]),
        ]);
    }
}
