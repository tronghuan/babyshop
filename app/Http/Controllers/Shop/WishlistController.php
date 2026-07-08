<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $default = $user->defaultWishlist();
        $default->load(['items.product.variants', 'items.variant']);

        $registries = $user->wishlists()->registries()
            ->withCount('items')
            ->with(['items.product'])
            ->latest()->get();

        return view('shop.account.wishlist', [
            'default' => $default,
            'registries' => $registries,
        ]);
    }

    /** Bật/tắt sản phẩm trong danh sách yêu thích mặc định (nút tim). */
    public function toggle(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'variant_id' => ['nullable', 'exists:product_variants,id'],
        ]);

        $wishlist = Auth::user()->defaultWishlist();

        $item = $wishlist->items()
            ->where('product_id', $data['product_id'])
            ->where('product_variant_id', $data['variant_id'] ?? null)
            ->first();

        if ($item) {
            $item->delete();
            $active = false;
        } else {
            $wishlist->items()->create([
                'product_id' => $data['product_id'],
                'product_variant_id' => $data['variant_id'] ?? null,
            ]);
            $active = true;
        }

        $count = $wishlist->items()->count();

        if ($request->expectsJson()) {
            return response()->json(['active' => $active, 'count' => $count]);
        }

        return back()->with('success', $active ? 'Đã thêm vào yêu thích.' : 'Đã bỏ khỏi yêu thích.');
    }

    /** Thêm một sản phẩm vào danh sách bất kỳ (dùng để đưa sang registry). */
    public function addItem(Request $request)
    {
        $data = $request->validate([
            'wishlist_id' => ['required', 'exists:wishlists,id'],
            'product_id'  => ['required', 'exists:products,id'],
            'variant_id'  => ['nullable', 'exists:product_variants,id'],
            'quantity_wanted' => ['nullable', 'integer', 'min:1'],
        ]);

        $wishlist = Auth::user()->wishlists()->findOrFail($data['wishlist_id']);

        WishlistItem::updateOrCreate(
            [
                'wishlist_id' => $wishlist->id,
                'product_id' => $data['product_id'],
                'product_variant_id' => $data['variant_id'] ?? null,
            ],
            ['quantity_wanted' => $data['quantity_wanted'] ?? 1],
        );

        return back()->with('success', 'Đã thêm sản phẩm vào danh sách.');
    }

    public function removeItem(WishlistItem $item)
    {
        abort_unless($item->wishlist->user_id === Auth::id(), 403);
        $item->delete();

        return back()->with('success', 'Đã xóa khỏi danh sách.');
    }

    public function storeRegistry(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'event_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        Auth::user()->wishlists()->create([
            'name' => $data['name'],
            'type' => 'registry',
            'event_date' => $data['event_date'] ?? null,
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'Đã tạo danh sách quà tặng.');
    }

    public function destroyRegistry(Wishlist $wishlist)
    {
        abort_unless($wishlist->user_id === Auth::id() && $wishlist->type === 'registry', 403);
        $wishlist->delete();

        return back()->with('success', 'Đã xóa danh sách quà tặng.');
    }

    /** Trang chia sẻ công khai của registry (không cần đăng nhập). */
    public function publicShow(string $token)
    {
        $registry = Wishlist::where('share_token', $token)->where('type', 'registry')
            ->with(['items.product.variants', 'items.variant', 'user'])
            ->firstOrFail();

        return view('shop.registry-public', compact('registry'));
    }
}
