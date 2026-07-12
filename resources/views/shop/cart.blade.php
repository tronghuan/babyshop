@extends('shop.layouts.app')
@section('title', 'Giỏ hàng')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <h1 class="text-2xl font-bold mb-6">Giỏ hàng</h1>

    @if ($cart->items->isEmpty())
        <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center">
            <div class="text-5xl mb-3">🛒</div>
            <p class="text-gray-500 mb-4">Giỏ hàng của bạn đang trống.</p>
            <a href="{{ route('shop.catalog') }}" class="inline-block bg-pink-500 text-white rounded-full px-6 py-3">Tiếp tục mua sắm</a>
        </div>
    @else
        <div class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-3">
                @foreach ($cart->items as $item)
                    <div class="bg-white rounded-2xl border border-gray-100 p-4 flex gap-4">
                        <a href="{{ $item->product ? route('shop.product', $item->product->slug) : '#' }}" class="shrink-0">
                            <img src="{{ $item->product?->cover_image_url ?? 'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?w=80&h=80&fit=crop&auto=format' }}"
                                 class="w-20 h-20 rounded-lg object-cover bg-gray-50" alt="">
                        </a>
                        <div class="flex-1 min-w-0">
                            <a href="{{ $item->product ? route('shop.product', $item->product->slug) : '#' }}"
                               class="font-medium text-gray-800 hover:text-pink-500 line-clamp-2">{{ $item->product?->name }}</a>
                            @if ($item->variant)<div class="text-sm text-gray-400">{{ $item->variant->name }}</div>@endif
                            <div class="text-pink-500 font-semibold mt-1">@vnd($item->price)</div>
                        </div>
                        <div class="flex flex-col items-end justify-between">
                            <form method="POST" action="{{ route('shop.cart.remove', $item) }}">
                                @csrf @method('DELETE')
                                <button class="text-gray-400 hover:text-red-500 text-sm">✕ Xóa</button>
                            </form>
                            <form method="POST" action="{{ route('shop.cart.update', $item) }}" class="flex items-center border border-gray-200 rounded-lg mt-2">
                                @csrf @method('PATCH')
                                <button name="quantity" value="{{ $item->quantity - 1 }}" class="px-3 py-1.5">−</button>
                                <span class="w-10 text-center text-sm">{{ $item->quantity }}</span>
                                <button name="quantity" value="{{ $item->quantity + 1 }}" class="px-3 py-1.5">+</button>
                            </form>
                            <div class="font-semibold mt-2">@vnd($item->line_total)</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl border border-gray-100 p-5 sticky top-24">
                    <h2 class="font-bold mb-4">Tóm tắt đơn hàng</h2>
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-gray-500">Tạm tính ({{ $cart->item_count }} sản phẩm)</span>
                        <span>@vnd($cart->subtotal)</span>
                    </div>
                    <div class="flex justify-between text-sm mb-2 text-gray-400">
                        <span>Phí vận chuyển</span><span>Tính ở bước thanh toán</span>
                    </div>
                    <div class="border-t my-3"></div>
                    <div class="flex justify-between font-bold text-lg mb-4">
                        <span>Tổng</span><span class="text-pink-500">@vnd($cart->subtotal)</span>
                    </div>
                    <a href="{{ route('shop.checkout') }}" class="block text-center bg-pink-500 text-white rounded-lg py-3 font-medium hover:bg-pink-600">
                        Tiến hành thanh toán
                    </a>
                    <a href="{{ route('shop.catalog') }}" class="block text-center text-sm text-gray-500 mt-3">Tiếp tục mua sắm</a>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
