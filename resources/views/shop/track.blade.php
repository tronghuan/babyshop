@extends('shop.layouts.app')
@section('title', 'Tra cứu đơn hàng')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-10">
    <h1 class="text-2xl font-bold mb-6 text-center">Tra cứu đơn hàng</h1>

    <form method="POST" action="{{ route('shop.track.submit') }}" class="bg-white rounded-2xl border border-gray-100 p-5 grid sm:grid-cols-3 gap-3 items-end">
        @csrf
        <div class="sm:col-span-1">
            <label class="text-sm text-gray-600">Mã đơn hàng</label>
            <input name="order_number" required value="{{ old('order_number') }}" placeholder="BS..." class="w-full mt-1 rounded-lg border-gray-200">
        </div>
        <div class="sm:col-span-1">
            <label class="text-sm text-gray-600">Số điện thoại</label>
            <input name="phone" required value="{{ old('phone') }}" class="w-full mt-1 rounded-lg border-gray-200">
        </div>
        <button class="bg-pink-500 text-white rounded-lg py-2.5 sm:col-span-1">Tra cứu</button>
    </form>

    @isset($order)
        <div class="mt-6">
            @include('shop.partials.order-summary', ['order' => $order])
        </div>
    @endisset
</div>
@endsection
