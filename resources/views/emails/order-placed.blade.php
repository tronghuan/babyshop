<x-mail::message>
# Cảm ơn bạn đã đặt hàng! 🍼

Xin chào **{{ $order->customer_name }}**,

Babyshop đã nhận được đơn hàng **{{ $order->order_number }}** của bạn.

<x-mail::table>
| Sản phẩm | SL | Thành tiền |
|:---------|:--:|-----------:|
@foreach ($order->items as $item)
| {{ $item->product_name }}{{ $item->variant_name ? ' ('.$item->variant_name.')' : '' }} | {{ $item->quantity }} | {{ number_format($item->subtotal,0,',','.') }} ₫ |
@endforeach
</x-mail::table>

**Tạm tính:** {{ number_format($order->subtotal,0,',','.') }} ₫
@if ($order->discount > 0)
**Giảm giá:** −{{ number_format($order->discount,0,',','.') }} ₫
@endif
@if ($order->loyalty_discount > 0)
**Điểm thưởng:** −{{ number_format($order->loyalty_discount,0,',','.') }} ₫
@endif
@if ($order->gift_card_amount > 0)
**Thẻ quà tặng:** −{{ number_format($order->gift_card_amount,0,',','.') }} ₫
@endif
**Phí vận chuyển:** {{ number_format($order->shipping_fee,0,',','.') }} ₫
**Tổng cộng:** {{ number_format($order->total,0,',','.') }} ₫

Giao đến: {{ $order->full_address }}

<x-mail::button :url="route('shop.order.success', $order->order_number)">
Xem chi tiết đơn hàng
</x-mail::button>

Cảm ơn bạn đã tin tưởng Babyshop 💕

Trân trọng,<br>
{{ config('app.name') }}
</x-mail::message>
