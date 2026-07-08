<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Combo extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'image', 'combo_price', 'starts_at', 'ends_at', 'is_active',
    ];

    protected $casts = [
        'combo_price' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(ComboItem::class);
    }

    public function scopeActive($query)
    {
        $now = now();
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    /** Tổng giá gốc các sản phẩm trong combo (để tính tiết kiệm). */
    public function getOriginalPriceAttribute(): float
    {
        return (float) $this->items->sum(function (ComboItem $item) {
            $price = $item->variant?->effective_price ?? $item->product?->effective_price ?? 0;
            return $price * $item->quantity;
        });
    }

    public function getSavingsAttribute(): float
    {
        return max(0, $this->original_price - (float) $this->combo_price);
    }

    public function getSavingsPercentAttribute(): int
    {
        if ($this->original_price <= 0) {
            return 0;
        }
        return (int) round($this->savings / $this->original_price * 100);
    }

    /** Còn hàng nếu tất cả sản phẩm trong combo còn đủ tồn. */
    public function getInStockAttribute(): bool
    {
        foreach ($this->items as $item) {
            if ($item->variant && $item->variant->stock < $item->quantity) {
                return false;
            }
        }
        return true;
    }
}
