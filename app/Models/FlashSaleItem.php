<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlashSaleItem extends Model
{
    protected $fillable = [
        'flash_sale_id', 'product_id', 'product_variant_id', 'sale_price', 'quantity_limit', 'sold_count',
    ];

    protected $casts = [
        'sale_price' => 'decimal:2',
    ];

    public function flashSale(): BelongsTo
    {
        return $this->belongsTo(FlashSale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /** Còn suất bán không (nếu có giới hạn số lượng). */
    public function getHasStockAttribute(): bool
    {
        return $this->quantity_limit === null || $this->sold_count < $this->quantity_limit;
    }
}
