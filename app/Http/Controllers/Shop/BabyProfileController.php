<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\BabyProfile;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BabyProfileController extends Controller
{
    public function index()
    {
        $profiles = Auth::user()->babyProfiles()->latest()->get();

        return view('shop.account.babies', compact('profiles'));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        Auth::user()->babyProfiles()->create($data);

        return back()->with('success', 'Đã thêm hồ sơ bé.');
    }

    public function update(Request $request, BabyProfile $baby)
    {
        $this->authorizeBaby($baby);
        $baby->update($this->validateData($request));

        return back()->with('success', 'Đã cập nhật hồ sơ bé.');
    }

    public function destroy(BabyProfile $baby)
    {
        $this->authorizeBaby($baby);
        $baby->delete();

        return back()->with('success', 'Đã xóa hồ sơ bé.');
    }

    /** Trang gợi ý sản phẩm theo giai đoạn phát triển của bé. */
    public function recommendations(BabyProfile $baby)
    {
        $this->authorizeBaby($baby);

        $ageGroup = $baby->age_group;

        $query = Product::active()->with(['variants', 'brand'])
            ->whereIn('gender', array_unique(['unisex', $baby->gender]));

        if ($ageGroup) {
            $query->where('age_group', $ageGroup);
        }

        $products = $query->latest()->take(12)->get();

        // Nếu quá ít gợi ý theo nhóm tuổi, bổ sung sản phẩm nổi bật cùng giới tính
        if ($products->count() < 4) {
            $products = Product::active()->with(['variants', 'brand'])
                ->whereIn('gender', array_unique(['unisex', $baby->gender]))
                ->orderByDesc('is_featured')->latest()
                ->take(12)->get();
        }

        return view('shop.account.baby-recommendations', [
            'baby' => $baby,
            'products' => $products,
            'ageGroupLabel' => $ageGroup ? (Product::AGE_GROUPS[$ageGroup] ?? null) : null,
        ]);
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', 'in:unisex,boy,girl'],
            'birthday' => ['nullable', 'date', 'before_or_equal:today'],
            'height' => ['nullable', 'numeric', 'min:0', 'max:250'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function authorizeBaby(BabyProfile $baby): void
    {
        abort_unless($baby->user_id === Auth::id(), 403);
    }
}
