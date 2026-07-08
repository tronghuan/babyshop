<?php

namespace App\Observers;

use App\Mail\BackInStockMail;
use App\Models\BackInStockRequest;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Mail;

class ProductVariantObserver
{
    /** Khi biến thể có hàng trở lại (0 → >0), báo cho những ai đã đăng ký. */
    public function updated(ProductVariant $variant): void
    {
        if (! $variant->wasChanged('stock')) {
            return;
        }
        if ((int) $variant->getOriginal('stock') > 0 || $variant->stock <= 0) {
            return;
        }

        $requests = BackInStockRequest::pending()
            ->where(function ($q) use ($variant) {
                $q->where('product_variant_id', $variant->id)
                    ->orWhere(fn ($q2) => $q2->where('product_id', $variant->product_id)->whereNull('product_variant_id'));
            })
            ->get();

        if ($requests->isEmpty()) {
            return;
        }

        $variant->loadMissing('product');

        foreach ($requests as $req) {
            Mail::to($req->email)->queue(new BackInStockMail($variant->product, $variant));
            $req->update(['notified_at' => now()]);
        }
    }
}
