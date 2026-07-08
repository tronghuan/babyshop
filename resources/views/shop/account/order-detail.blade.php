@extends('shop.layouts.app')
@section('title', 'Đơn hàng ' . $order->order_number)

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <div class="grid lg:grid-cols-4 gap-6">
        <aside class="lg:col-span-1">@include('shop.partials.account-nav')</aside>
        <div class="lg:col-span-3">
            <div class="flex items-center justify-between mb-4">
                <a href="{{ route('shop.account.orders') }}" class="text-sm text-gray-500">← Quay lại danh sách</a>
                <form method="POST" action="{{ route('shop.order.reorder', $order) }}">@csrf
                    <button class="text-sm bg-pink-500 text-white rounded-lg px-4 py-2">Mua lại đơn này</button>
                </form>
            </div>

            @include('shop.partials.order-summary', ['order' => $order])

            @if ($order->statusHistories->isNotEmpty())
                <div class="bg-white rounded-2xl border border-gray-100 p-5 mt-4">
                    <h2 class="font-bold mb-3">Lịch sử trạng thái</h2>
                    <ol class="space-y-2 text-sm">
                        @foreach ($order->statusHistories as $h)
                            <li class="flex gap-3">
                                <span class="text-gray-400 whitespace-nowrap">{{ $h->created_at->format('d/m H:i') }}</span>
                                <span class="font-medium">{{ $h->status_label }}</span>
                                @if ($h->note)<span class="text-gray-500">— {{ $h->note }}</span>@endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
