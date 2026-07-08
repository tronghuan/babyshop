<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promotion extends Model
{
    protected $fillable = [
        'name', 'code', 'description', 'type', 'value', 'max_discount', 'min_subtotal',
        'scope', 'scope_ids', 'is_auto', 'stackable', 'usage_limit', 'used_count',
        'usage_limit_per_user', 'starts_at', 'ends_at', 'is_active',
    ];

    protected $casts = [
        'scope_ids' => 'array',
        'is_auto' => 'boolean',
        'stackable' => 'boolean',
        'is_active' => 'boolean',
        'value' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'min_subtotal' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function usages(): HasMany
    {
        return $this->hasMany(PromotionUsage::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Còn trong khoảng thời gian hiệu lực và chưa vượt tổng lượt dùng. */
    public function isCurrentlyValid(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }
        return true;
    }

    /** Kiểm tra một user còn được dùng KM này không (giới hạn theo user). */
    public function userCanUse(?int $userId): bool
    {
        if ($this->usage_limit_per_user === null || $userId === null) {
            return true;
        }
        $count = $this->usages()->where('user_id', $userId)->count();
        return $count < $this->usage_limit_per_user;
    }

    /**
     * Tính số tiền giảm cho một giỏ hàng.
     *
     * @param float $eligibleSubtotal Tổng tiền phần hàng đủ điều kiện (theo scope)
     * @param float $shippingFee       Phí ship hiện tại (cho loại free_shipping)
     */
    public function discountFor(float $eligibleSubtotal, float $shippingFee = 0): float
    {
        if ($this->min_subtotal && $eligibleSubtotal < (float) $this->min_subtotal) {
            return 0;
        }

        return match ($this->type) {
            'percentage' => $this->capPercentage($eligibleSubtotal),
            'fixed' => min((float) $this->value, $eligibleSubtotal),
            'free_shipping' => $shippingFee,
            default => 0,
        };
    }

    private function capPercentage(float $subtotal): float
    {
        $amount = $subtotal * ((float) $this->value / 100);
        if ($this->max_discount !== null) {
            $amount = min($amount, (float) $this->max_discount);
        }
        return round($amount, 2);
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'percentage' => 'Giảm theo %',
            'fixed' => 'Giảm số tiền',
            'free_shipping' => 'Miễn phí ship',
            default => $this->type,
        };
    }
}
