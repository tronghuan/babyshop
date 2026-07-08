<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WishlistItem extends Model
{
    protected $fillable = [
        'wishlist_id', 'product_id', 'product_variant_id', 'quantity_wanted', 'purchased_qty', 'note',
    ];

    public function wishlist(): BelongsTo
    {
        return $this->belongsTo(Wishlist::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /** Số lượng còn cần được tặng (registry). */
    public function getRemainingAttribute(): int
    {
        return max(0, $this->quantity_wanted - $this->purchased_qty);
    }
}
