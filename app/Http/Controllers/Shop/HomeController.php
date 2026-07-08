<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $featured = Product::active()->with('variants', 'activeFlashItems')
            ->where('is_featured', true)
            ->latest()
            ->take(8)
            ->get();

        $newArrivals = Product::active()->with('variants', 'activeFlashItems')
            ->latest()
            ->take(8)
            ->get();

        $rootCategories = Category::active()->roots()
            ->with(['children' => fn ($q) => $q->active()])
            ->orderBy('sort_order')
            ->take(8)
            ->get();

        return view('shop.home', compact('featured', 'newArrivals', 'rootCategories'));
    }
}
