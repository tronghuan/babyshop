@extends('shop.layouts.app')
@section('title', 'Cổng thanh toán (mô phỏng)')

@section('content')
<div class="max-w-md mx-auto px-4 py-12">
    <div class="bg-white rounded-2xl border border-gray-100 p-6 text-center">
        <div class="text-4xl">💳</div>
        <h1 class="mt-2 text-xl font-bold text-gray-800">Cổng thanh toán mô phỏng</h1>
        <p class="mt-1 text-sm text-gray-500">Đây là môi trường demo. Cắm khóa VNPay/Momo/ZaloPay thật để dùng cổng thật.</p>

        <div class="mt-5 bg-gray-50 rounded-xl p-4 text-left text-sm">
            <div class="flex justify-between"><span class="text-gray-500">Đơn hàng</span><b>{{ $order->order_number }}</b></div>
            <div class="flex justify-between mt-1"><span class="text-gray-500">Phương thức</span><span>{{ \App\Models\Order::PAYMENT_METHODS[$order->payment_method] ?? $order->payment_method }}</span></div>
            <div class="flex justify-between mt-1"><span class="text-gray-500">Số tiền</span><b class="text-pink-500">@vnd($order->total)</b></div>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3">
            <form method="POST" action="{{ route('payment.mock.confirm', $order->order_number) }}">
                @csrf
                <input type="hidden" name="status" value="success">
                <button class="w-full bg-green-500 text-white rounded-lg py-3 font-medium hover:bg-green-600">✓ Thanh toán thành công</button>
            </form>
            <form method="POST" action="{{ route('payment.mock.confirm', $order->order_number) }}">
                @csrf
                <input type="hidden" name="status" value="fail">
                <button class="w-full bg-gray-200 text-gray-700 rounded-lg py-3 font-medium hover:bg-gray-300">✕ Hủy thanh toán</button>
            </form>
        </div>
    </div>
</div>
@endsection
