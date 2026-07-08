<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\SizeGuide;

class SizeGuideController extends Controller
{
    public function index()
    {
        $guides = SizeGuide::active()->with('category')->orderBy('sort_order')->get();

        return view('shop.size-guide', compact('guides'));
    }
}
