@extends('shop.layouts.app')
@section('title', $registry->name)
@section('meta_description', 'Danh sách quà tặng: '.$registry->name)

@section('content')
<div class="max-w-5xl mx-auto px-4 py-8">
    <div class="bg-gradient-to-r from-pink-100 to-sky-100 rounded-2xl p-6 text-center">
        <div class="text-3xl">🎁</div>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">{{ $registry->name }}</h1>
        <p class="mt-1 text-gray-600">Danh sách quà tặng của {{ $registry->user->name }}</p>
        @if ($registry->event_date)
            <p class="mt-1 text-sm text-gray-500">📅 {{ $registry->event_date->format('d/m/Y') }}</p>
        @endif
        @if ($registry->description)
            <p class="mt-3 max-w-xl mx-auto text-sm text-gray-600">{{ $registry->description }}</p>
        @endif
    </div>

    <p class="mt-6 text-center text-sm text-gray-500">Chọn một món quà bên dưới để gửi tặng bé yêu 💝</p>

    @if ($registry->items->isEmpty())
        <div class="mt-6 bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">
            Danh sách chưa có sản phẩm nào.
        </div>
    @else
        <div class="mt-6 grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($registry->items as $item)
                @continue(!$item->product)
                <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden flex flex-col">
                    <a href="{{ route('shop.product', $item->product->slug) }}" class="aspect-square bg-gray-50 overflow-hidden">
                        <img src="{{ $item->product->cover_image ? asset('storage/'.$item->product->cover_image) : 'https://placehold.co/300x300?text=%F0%9F%8D%BC' }}" class="w-full h-full object-cover" alt="">
                    </a>
                    <div class="p-3 flex flex-col flex-1">
                        <a href="{{ route('shop.product', $item->product->slug) }}" class="text-sm font-medium text-gray-700 line-clamp-2 hover:text-pink-500">{{ $item->product->name }}</a>
                        <div class="text-pink-500 font-bold mt-1">@vnd($item->product->effective_price)</div>
                        <div class="mt-1 text-xs {{ $item->remaining > 0 ? 'text-gray-400' : 'text-green-500' }}">
                            @if ($item->remaining > 0)
                                Còn cần {{ $item->remaining }}/{{ $item->quantity_wanted }}
                            @else
                                ✓ Đã đủ quà
                            @endif
                        </div>
                        <button type="button" onclick="addToCart({{ $item->product->id }}, {{ $item->product_variant_id ?? 'null' }}, 1)"
                                class="mt-3 text-sm bg-pink-500 text-white rounded-lg py-2 disabled:opacity-50"
                                @if(!$item->product->in_stock || $item->remaining <= 0) disabled @endif>
                            💝 Tặng món này
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
