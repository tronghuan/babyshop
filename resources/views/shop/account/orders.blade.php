@extends('shop.layouts.app')
@section('title', 'Đơn hàng của tôi')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <div class="grid lg:grid-cols-4 gap-6">
        <aside class="lg:col-span-1">@include('shop.partials.account-nav')</aside>
        <div class="lg:col-span-3">
            <h1 class="text-xl font-bold mb-4">Đơn hàng của tôi</h1>

            @if ($orders->isEmpty())
                <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">
                    Bạn chưa có đơn hàng nào.
                    <div class="mt-3"><a href="{{ route('shop.catalog') }}" class="text-pink-500">Mua sắm ngay →</a></div>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($orders as $order)
                        <div class="bg-white rounded-2xl border border-gray-100 p-4 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="font-semibold">{{ $order->order_number }}</div>
                                <div class="text-sm text-gray-400">{{ $order->created_at->format('d/m/Y H:i') }} · {{ $order->items_count }} sản phẩm</div>
                            </div>
                            <div class="text-pink-500 font-semibold">@vnd($order->total)</div>
                            <span class="text-sm px-3 py-1 rounded-full bg-gray-100">{{ $order->status_label }}</span>
                            <div class="flex gap-2">
                                <a href="{{ route('shop.account.order', $order) }}" class="text-sm border border-gray-200 rounded-lg px-3 py-1.5">Chi tiết</a>
                                <form method="POST" action="{{ route('shop.order.reorder', $order) }}">@csrf
                                    <button class="text-sm bg-pink-500 text-white rounded-lg px-3 py-1.5">Mua lại</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
