<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\BackInStockRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    /** Trang danh sách sản phẩm + bộ lọc (dùng chung cho toàn bộ và theo danh mục). */
    public function index(Request $request, ?Category $category = null)
    {
        $query = Product::active()->with(['variants', 'brand', 'activeFlashItems']);

        if ($category) {
            $query->whereIn('category_id', $category->descendantIds());
        }

        // Lọc theo thương hiệu
        if ($brandIds = array_filter((array) $request->input('brand', []))) {
            $query->whereIn('brand_id', $brandIds);
        }

        // Lọc theo giới tính
        if ($gender = $request->input('gender')) {
            if (array_key_exists($gender, Product::GENDERS)) {
                $query->where('gender', $gender);
            }
        }

        // Lọc theo nhóm tuổi
        if ($age = $request->input('age')) {
            if (array_key_exists($age, Product::AGE_GROUPS)) {
                $query->where('age_group', $age);
            }
        }

        // Lọc theo khoảng giá (áp trên giá hiệu lực: ưu tiên sale_price)
        $priceExpr = 'COALESCE(sale_price, price)';
        if ($request->filled('min_price')) {
            $query->whereRaw("$priceExpr >= ?", [(float) $request->input('min_price')]);
        }
        if ($request->filled('max_price')) {
            $query->whereRaw("$priceExpr <= ?", [(float) $request->input('max_price')]);
        }

        // Từ khóa
        if ($keyword = trim((string) $request->input('q', ''))) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('short_description', 'like', "%{$keyword}%");
            });
        }

        // Sắp xếp
        switch ($request->input('sort')) {
            case 'price_asc':
                $query->orderByRaw("$priceExpr asc");
                break;
            case 'price_desc':
                $query->orderByRaw("$priceExpr desc");
                break;
            case 'popular':
                $query->orderByDesc('view_count');
                break;
            case 'name':
                $query->orderBy('name');
                break;
            default:
                $query->latest();
        }

        $products = $query->paginate(12)->withQueryString();

        $brands = Brand::active()->orderBy('name')->get();
        $rootCategories = Category::active()->roots()
            ->with(['children' => fn ($q) => $q->active()])
            ->orderBy('sort_order')->get();

        return view('shop.catalog', [
            'products' => $products,
            'category' => $category,
            'brands' => $brands,
            'rootCategories' => $rootCategories,
            'genders' => Product::GENDERS,
            'ageGroups' => Product::AGE_GROUPS,
            'filters' => $request->only(['brand', 'gender', 'age', 'min_price', 'max_price', 'sort', 'q']),
        ]);
    }

    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);

        $product->increment('view_count');
        $product->load(['images', 'variants' => fn ($q) => $q->where('is_active', true), 'brand', 'category']);

        $related = Product::active()->with('variants', 'activeFlashItems')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->take(4)->get();

        return view('shop.product', compact('product', 'related'));
    }

    /** Đăng ký nhận thông báo khi sản phẩm/biến thể có hàng lại. */
    public function backInStock(Request $request, Product $product)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'variant_id' => ['nullable', 'exists:product_variants,id'],
        ]);

        BackInStockRequest::firstOrCreate(
            [
                'product_id' => $product->id,
                'product_variant_id' => $data['variant_id'] ?? null,
                'email' => $data['email'],
                'notified_at' => null,
            ],
        );

        return back()->with('success', 'Chúng tôi sẽ báo bạn ngay khi sản phẩm có hàng trở lại!');
    }
}
