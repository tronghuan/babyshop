<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id', 'sku', 'name', 'options',
        'price', 'sale_price', 'stock', 'low_stock_threshold', 'weight', 'is_active',
    ];

    protected $casts = [
        'options' => 'array',
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Giá hiệu lực của biến thể: giá riêng nếu có, ngược lại lấy theo sản phẩm. */
    public function getEffectivePriceAttribute(): float
    {
        if ($this->sale_price !== null) {
            return (float) $this->sale_price;
        }
        if ($this->price !== null) {
            return (float) $this->price;
        }
        return (float) $this->product->effective_price;
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->stock <= $this->low_stock_threshold;
    }
}
