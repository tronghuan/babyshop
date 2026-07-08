<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    protected $fillable = [
        'user_id', 'product_id', 'product_variant_id', 'quantity', 'interval',
        'next_delivery_at', 'status', 'price',
    ];

    protected $casts = [
        'next_delivery_at' => 'date',
        'price' => 'decimal:2',
    ];

    public const INTERVALS = [
        'weekly' => 'Hàng tuần',
        'biweekly' => '2 tuần/lần',
        'monthly' => 'Hàng tháng',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function getIntervalLabelAttribute(): string
    {
        return self::INTERVALS[$this->interval] ?? $this->interval;
    }

    /** Cộng chu kỳ vào một mốc ngày. */
    public function advanceFrom(\Illuminate\Support\Carbon $from): \Illuminate\Support\Carbon
    {
        return match ($this->interval) {
            'weekly' => $from->copy()->addWeek(),
            'biweekly' => $from->copy()->addWeeks(2),
            default => $from->copy()->addMonth(),
        };
    }
}
