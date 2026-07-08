<x-mail::message>
# Giỏ hàng đang chờ bạn 🛒

Xin chào **{{ $customerName }}**,

Bạn còn {{ $cart->item_count }} sản phẩm trong giỏ hàng tại Babyshop. Đừng để bé yêu chờ lâu nhé!

<x-mail::table>
| Sản phẩm | SL |
|:---------|:--:|
@foreach ($cart->items as $item)
| {{ $item->product?->name }}{{ $item->variant?->name ? ' ('.$item->variant->name.')' : '' }} | {{ $item->quantity }} |
@endforeach
</x-mail::table>

**Tạm tính:** {{ number_format($cart->subtotal,0,',','.') }} ₫

<x-mail::button :url="route('shop.cart')">
Hoàn tất đơn hàng
</x-mail::button>

Trân trọng,<br>
{{ config('app.name') }}
</x-mail::message>
