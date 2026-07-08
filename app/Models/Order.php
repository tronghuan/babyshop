<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'user_id',
        'customer_name', 'customer_phone', 'customer_email',
        'province', 'district', 'ward', 'address_line', 'note',
        'subtotal', 'shipping_fee', 'discount', 'total',
        'promotion_id', 'coupon_code', 'gift_card_amount', 'gift_card_id', 'affiliate_id',
        'points_earned', 'points_redeemed', 'loyalty_discount',
        'shipping_method', 'shipping_carrier', 'tracking_code',
        'payment_method', 'payment_status', 'transaction_id', 'status', 'paid_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'gift_card_amount' => 'decimal:2',
        'loyalty_discount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public const STATUSES = [
        'pending'   => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'preparing' => 'Đang chuẩn bị',
        'shipping'  => 'Đang giao',
        'delivered' => 'Đã giao',
        'cancelled' => 'Đã hủy',
    ];

    public const PAYMENT_METHODS = [
        'cod'     => 'Thanh toán khi nhận hàng (COD)',
        'bank'    => 'Chuyển khoản / QR',
        'momo'    => 'Ví Momo',
        'zalopay' => 'ZaloPay',
        'card'    => 'Thẻ tín dụng',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function giftCard(): BelongsTo
    {
        return $this->belongsTo(GiftCard::class);
    }

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function getFullAddressAttribute(): string
    {
        return collect([$this->address_line, $this->ward, $this->district, $this->province])
            ->filter()->implode(', ');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Ghi nhận đổi trạng thái + lưu lịch sử. */
    public function changeStatus(string $status, ?string $note = null): void
    {
        $this->update(['status' => $status]);
        $this->statusHistories()->create(['status' => $status, 'note' => $note]);
    }

    public static function generateNumber(): string
    {
        return 'BS' . now()->format('ymd') . strtoupper(substr(uniqid(), -6));
    }
}
