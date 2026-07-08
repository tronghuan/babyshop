@extends('shop.layouts.app')
@section('title', 'Đặt hàng thành công')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-10">
    <div class="text-center mb-6">
        <div class="text-6xl mb-3">🎉</div>
        <h1 class="text-2xl font-bold text-gray-800">Đặt hàng thành công!</h1>
        <p class="text-gray-500 mt-2">Cảm ơn bạn đã mua sắm tại Babyshop. Chúng tôi sẽ liên hệ xác nhận trong thời gian sớm nhất.</p>
    </div>

    @include('shop.partials.order-summary', ['order' => $order])

    <div class="flex gap-3 mt-6 justify-center">
        <a href="{{ route('shop.catalog') }}" class="bg-gray-100 rounded-lg px-5 py-3 text-sm">Tiếp tục mua sắm</a>
        <a href="{{ route('shop.track') }}" class="bg-pink-500 text-white rounded-lg px-5 py-3 text-sm">Tra cứu đơn hàng</a>
    </div>
</div>
@endsection
