<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class SubscriptionController extends Controller
{
    public function index()
    {
        $subscriptions = Auth::user()->subscriptions()
            ->with(['product', 'variant'])->latest()->get();

        return view('shop.account.subscriptions', [
            'subscriptions' => $subscriptions,
            'intervals' => Subscription::INTERVALS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'variant_id' => ['nullable', 'exists:product_variants,id'],
            'quantity'   => ['nullable', 'integer', 'min:1'],
            'interval'   => ['required', 'in:' . implode(',', array_keys(Subscription::INTERVALS))],
        ]);

        $product = Product::findOrFail($data['product_id']);
        $variant = ! empty($data['variant_id']) ? ProductVariant::find($data['variant_id']) : null;
        $price = $variant?->effective_price ?? $product->effective_price;

        $sub = new Subscription([
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'quantity' => $data['quantity'] ?? 1,
            'interval' => $data['interval'],
            'status' => 'active',
            'price' => $price,
        ]);
        $sub->user_id = Auth::id();
        $sub->next_delivery_at = $sub->advanceFrom(Carbon::today());
        $sub->save();

        return redirect()->route('shop.account.subscriptions')
            ->with('success', 'Đã đăng ký giao hàng định kỳ.');
    }

    public function update(Request $request, Subscription $subscription)
    {
        $this->authorizeSub($subscription);
        $data = $request->validate([
            'action' => ['required', 'in:pause,resume,cancel'],
        ]);

        $status = match ($data['action']) {
            'pause' => 'paused',
            'resume' => 'active',
            'cancel' => 'cancelled',
        };
        $subscription->update(['status' => $status]);

        return back()->with('success', 'Đã cập nhật đăng ký định kỳ.');
    }

    public function destroy(Subscription $subscription)
    {
        $this->authorizeSub($subscription);
        $subscription->delete();

        return back()->with('success', 'Đã xóa đăng ký định kỳ.');
    }

    private function authorizeSub(Subscription $subscription): void
    {
        abort_unless($subscription->user_id === Auth::id(), 403);
    }
}
