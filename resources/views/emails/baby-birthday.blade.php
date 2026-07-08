<x-mail::message>
# 🎂 Chúc mừng sinh nhật bé {{ $baby->name }}!

Babyshop chúc bé {{ $baby->name }} luôn khỏe mạnh, hay ăn chóng lớn và thật nhiều niềm vui! 🎉

@if ($couponCode)
Nhân dịp đặc biệt này, Babyshop gửi tặng gia đình mã giảm giá:

<x-mail::panel>
🎁 Mã quà tặng: **{{ $couponCode }}**
</x-mail::panel>

<x-mail::button :url="url('/san-pham')">
Mua sắm ngay
</x-mail::button>
@endif

Yêu thương,<br>
{{ config('app.name') }}
</x-mail::message>
