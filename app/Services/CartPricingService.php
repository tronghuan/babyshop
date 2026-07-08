<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\GiftCard;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Tính toán tổng tiền giỏ hàng có áp khuyến mãi:
 * - Khuyến mãi tự động (cart rules)
 * - Mã giảm giá (coupon) do khách nhập
 * - Thẻ quà tặng (gift card)
 * - Miễn phí ship
 */
class CartPricingService
{
    public function __construct(private LoyaltyService $loyalty)
    {
    }

    /**
     * @return array{
     *   subtotal: float, discount: float, shipping_fee: float,
     *   gift_card_amount: float, loyalty_discount: float, points_redeemed: int,
     *   redeemable_points: int, total: float,
     *   applied_promotions: Collection, coupon: ?Promotion, coupon_error: ?string,
     *   gift_card: ?GiftCard, gift_card_error: ?string, free_shipping: bool
     * }
     */
    public function price(Cart $cart, float $shippingFee = 0, ?string $couponCode = null, ?string $giftCardCode = null, ?int $userId = null, int $redeemPoints = 0): array
    {
        $cart->loadMissing('items.product', 'items.variant');
        $subtotal = $cart->subtotal;

        $applied = collect();
        $freeShipping = false;
        $discount = 0.0;

        // 1) Khuyến mãi tự động
        $autoPromos = Promotion::active()->where('is_auto', true)->get()
            ->filter(fn (Promotion $p) => $p->isCurrentlyValid());
        foreach ($autoPromos as $promo) {
            $eligible = $this->eligibleSubtotal($cart, $promo);
            $d = $promo->discountFor($eligible, $shippingFee);
            if ($promo->type === 'free_shipping' && $d > 0) {
                $freeShipping = true;
            }
            if ($d > 0) {
                $discount += ($promo->type === 'free_shipping') ? 0 : $d;
                $applied->push($promo);
            }
        }

        // 2) Coupon do khách nhập
        $coupon = null;
        $couponError = null;
        if ($couponCode = trim((string) $couponCode)) {
            [$coupon, $couponError, $cDiscount, $cFreeShip] = $this->applyCoupon($cart, $couponCode, $shippingFee, $userId);
            if ($coupon && ! $couponError) {
                $discount += $cDiscount;
                $freeShipping = $freeShipping || $cFreeShip;
            }
        }

        $effectiveShipping = $freeShipping ? 0.0 : $shippingFee;
        $discount = min($discount, $subtotal);                 // không giảm quá tiền hàng
        $payable = max(0, $subtotal - $discount + $effectiveShipping);

        // 3) Tiêu điểm thưởng (loyalty)
        $user = $userId ? User::find($userId) : null;
        $redeemablePoints = $user ? $this->loyalty->maxRedeemablePoints($user, $payable) : 0;
        $pointsRedeemed = 0;
        $loyaltyDiscount = 0.0;
        if ($user && $redeemPoints > 0) {
            $pointsRedeemed = min($redeemPoints, $redeemablePoints);
            $loyaltyDiscount = $this->loyalty->pointsToMoney($pointsRedeemed);
            $payable = max(0, $payable - $loyaltyDiscount);
        }

        // 4) Gift card (áp trên phần còn lại)
        $giftCard = null;
        $giftCardError = null;
        $giftCardAmount = 0.0;
        if ($giftCardCode = trim((string) $giftCardCode)) {
            [$giftCard, $giftCardError] = $this->resolveGiftCard($giftCardCode);
            if ($giftCard && ! $giftCardError) {
                $giftCardAmount = min((float) $giftCard->balance, $payable);
            }
        }

        $total = max(0, $payable - $giftCardAmount);

        return [
            'subtotal' => round($subtotal, 2),
            'discount' => round($discount, 2),
            'shipping_fee' => round($effectiveShipping, 2),
            'gift_card_amount' => round($giftCardAmount, 2),
            'loyalty_discount' => round($loyaltyDiscount, 2),
            'points_redeemed' => $pointsRedeemed,
            'redeemable_points' => $redeemablePoints,
            'total' => round($total, 2),
            'applied_promotions' => $applied,
            'coupon' => $couponError ? null : $coupon,
            'coupon_error' => $couponError,
            'gift_card' => $giftCardError ? null : $giftCard,
            'gift_card_error' => $giftCardError,
            'free_shipping' => $freeShipping,
        ];
    }

    /** @return array{0: ?Promotion, 1: ?string, 2: float, 3: bool} */
    private function applyCoupon(Cart $cart, string $code, float $shippingFee, ?int $userId): array
    {
        $promo = Promotion::where('code', $code)->first();

        if (! $promo) {
            return [null, 'Mã giảm giá không tồn tại.', 0, false];
        }
        if (! $promo->isCurrentlyValid()) {
            return [$promo, 'Mã giảm giá đã hết hạn hoặc hết lượt sử dụng.', 0, false];
        }
        if (! $promo->userCanUse($userId)) {
            return [$promo, 'Bạn đã dùng hết số lượt cho mã này.', 0, false];
        }

        $eligible = $this->eligibleSubtotal($cart, $promo);
        if ($promo->min_subtotal && $eligible < (float) $promo->min_subtotal) {
            return [$promo, 'Đơn hàng chưa đạt giá trị tối thiểu để dùng mã.', 0, false];
        }

        $discount = $promo->discountFor($eligible, $shippingFee);
        if ($discount <= 0 && $promo->type !== 'free_shipping') {
            return [$promo, 'Mã không áp dụng được cho các sản phẩm trong giỏ.', 0, false];
        }

        $freeShip = $promo->type === 'free_shipping';
        return [$promo, null, $freeShip ? 0 : $discount, $freeShip];
    }

    /** @return array{0: ?GiftCard, 1: ?string} */
    private function resolveGiftCard(string $code): array
    {
        $card = GiftCard::where('code', $code)->first();
        if (! $card) {
            return [null, 'Thẻ quà tặng không tồn tại.'];
        }
        if (! $card->isRedeemable()) {
            return [$card, 'Thẻ quà tặng không còn hiệu lực hoặc đã hết số dư.'];
        }
        return [$card, null];
    }

    /** Tổng tiền phần hàng đủ điều kiện theo phạm vi (scope) của KM. */
    private function eligibleSubtotal(Cart $cart, Promotion $promo): float
    {
        if ($promo->scope === 'all' || empty($promo->scope_ids)) {
            return $cart->subtotal;
        }

        $ids = array_map('intval', $promo->scope_ids);

        return (float) $cart->items->filter(function ($item) use ($promo, $ids) {
            if ($promo->scope === 'product') {
                return in_array((int) $item->product_id, $ids, true);
            }
            if ($promo->scope === 'category') {
                return $item->product && in_array((int) $item->product->category_id, $ids, true);
            }
            return false;
        })->sum(fn ($item) => $item->price * $item->quantity);
    }
}
