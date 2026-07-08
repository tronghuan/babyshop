<x-mail::message>
# 🎉 Sản phẩm đã có hàng trở lại!

Tin vui! Sản phẩm bạn quan tâm đã có hàng tại Babyshop:

**{{ $product->name }}**@if ($variant) — {{ $variant->name }}@endif

Nhanh tay đặt hàng kẻo lại hết nhé!

<x-mail::button :url="route('shop.product', $product->slug)">
Xem sản phẩm
</x-mail::button>

Trân trọng,<br>
{{ config('app.name') }}
</x-mail::message>
