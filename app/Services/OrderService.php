<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\ProductVariant;
use App\Services\LoyaltyService;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private CartService $cartService)
    {
    }

    /**
     * Tạo đơn hàng từ giỏ hàng hiện tại.
     *
     * @param array $data customer_name, customer_phone, customer_email, province, district, ward,
     *                    address_line, note, shipping_method, shipping_fee, payment_method
     */
    public function createFromCart(Cart $cart, array $data, ?int $userId = null): Order
    {
        $order = DB::transaction(function () use ($cart, $data, $userId) {
            $cart->load('items.product', 'items.variant');

            if ($cart->items->isEmpty()) {
                throw new \RuntimeException('Giỏ hàng trống.');
            }

            $subtotal = $cart->subtotal;
            $shippingFee = (float) ($data['shipping_fee'] ?? 0);
            $discount = (float) ($data['discount'] ?? 0);
            $giftCardAmount = (float) ($data['gift_card_amount'] ?? 0);
            $loyaltyDiscount = (float) ($data['loyalty_discount'] ?? 0);
            $pointsRedeemed = (int) ($data['points_redeemed'] ?? 0);
            $total = max(0, $subtotal + $shippingFee - $discount - $giftCardAmount - $loyaltyDiscount);

            $order = Order::create([
                'order_number'   => Order::generateNumber(),
                'user_id'        => $userId,
                'customer_name'  => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'province'       => $data['province'],
                'district'       => $data['district'],
                'ward'           => $data['ward'],
                'address_line'   => $data['address_line'],
                'note'           => $data['note'] ?? null,
                'subtotal'       => $subtotal,
                'shipping_fee'   => $shippingFee,
                'discount'       => $discount,
                'total'          => $total,
                'promotion_id'   => $data['promotion_id'] ?? null,
                'coupon_code'    => $data['coupon_code'] ?? null,
                'gift_card_amount' => $giftCardAmount,
                'gift_card_id'   => $data['gift_card_id'] ?? null,
                'affiliate_id'   => $data['affiliate_id'] ?? null,
                'points_redeemed' => $pointsRedeemed,
                'loyalty_discount' => $loyaltyDiscount,
                'shipping_method' => $data['shipping_method'] ?? null,
                'payment_method' => $data['payment_method'] ?? 'cod',
                'payment_status' => 'pending',
                'status'         => 'pending',
            ]);

            foreach ($cart->items as $item) {
                $order->items()->create([
                    'product_id'         => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'product_name'       => $item->product?->name ?? 'Sản phẩm',
                    'variant_name'       => $item->variant?->name,
                    'sku'                => $item->variant?->sku ?? $item->product?->sku,
                    'price'              => $item->price,
                    'quantity'           => $item->quantity,
                    'subtotal'           => $item->price * $item->quantity,
                ]);

                // Trừ tồn kho nếu có biến thể
                if ($item->product_variant_id) {
                    ProductVariant::where('id', $item->product_variant_id)
                        ->where('stock', '>=', $item->quantity)
                        ->decrement('stock', $item->quantity);
                }
            }

            $order->statusHistories()->create([
                'status' => 'pending',
                'note' => 'Đơn hàng được tạo',
            ]);

            // Ghi nhận sử dụng khuyến mãi
            if (! empty($data['promotion_id']) && $discount > 0) {
                Promotion::whereKey($data['promotion_id'])->increment('used_count');
                $order->promotion?->usages()->create([
                    'promotion_id' => $data['promotion_id'],
                    'user_id' => $userId,
                    'order_id' => $order->id,
                    'discount_amount' => $discount,
                ]);
            }

            // Trừ số dư thẻ quà tặng
            if (! empty($data['gift_card_id']) && $giftCardAmount > 0) {
                $card = GiftCard::lockForUpdate()->find($data['gift_card_id']);
                if ($card) {
                    $card->decrement('balance', min($giftCardAmount, (float) $card->balance));
                    $card->transactions()->create([
                        'order_id' => $order->id,
                        'type' => 'redeem',
                        'amount' => -$giftCardAmount,
                    ]);
                }
            }

            // Tạo bản ghi hoa hồng affiliate (chờ duyệt)
            if (! empty($data['affiliate_id'])) {
                $affiliate = \App\Models\Affiliate::find($data['affiliate_id']);
                if ($affiliate && $affiliate->is_active) {
                    $affiliate->conversions()->create([
                        'order_id' => $order->id,
                        'order_total' => $total,
                        'commission' => $affiliate->commissionFor($total),
                        'status' => 'pending',
                    ]);
                }
            }

            // Trừ điểm thưởng đã dùng
            if ($pointsRedeemed > 0 && $userId) {
                $user = \App\Models\User::find($userId);
                if ($user) {
                    app(LoyaltyService::class)->redeem($user, $pointsRedeemed, $order);
                }
            }

            // Dọn giỏ
            $cart->items()->delete();

            return $order;
        });

        // Gửi email xác nhận đơn (hàng đợi) sau khi commit
        if ($order->customer_email) {
            \Illuminate\Support\Facades\Mail::to($order->customer_email)
                ->queue(new \App\Mail\OrderPlacedMail($order));
        }

        return $order;
    }
}
