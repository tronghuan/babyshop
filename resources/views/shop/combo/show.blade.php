@extends('shop.layouts.app')
@section('title', $combo->name)
@section('meta_description', Str::limit(strip_tags($combo->description), 150))

@section('content')
<div class="max-w-5xl mx-auto px-4 py-8">
    <nav class="text-sm text-gray-500 mb-4">
        <a href="{{ route('shop.home') }}" class="hover:text-pink-500">Trang chủ</a>
        <span class="mx-1">/</span>
        <a href="{{ route('shop.combo') }}" class="hover:text-pink-500">Combo</a>
        <span class="mx-1">/</span><span class="text-gray-700">{{ $combo->name }}</span>
    </nav>

    <div class="grid md:grid-cols-2 gap-8">
        <div class="aspect-square bg-white rounded-2xl border border-gray-100 overflow-hidden">
            <img src="{{ $combo->image ? asset('storage/'.$combo->image) : 'https://placehold.co/600x600?text=Combo' }}" class="w-full h-full object-cover" alt="{{ $combo->name }}">
        </div>
        <div>
            <h1 class="text-2xl font-bold text-gray-800">{{ $combo->name }}</h1>
            @if ($combo->description)<p class="mt-3 text-gray-600">{{ $combo->description }}</p>@endif

            <div class="mt-5 bg-gray-50 rounded-xl p-4">
                <div class="text-sm font-semibold mb-3">Combo gồm {{ $combo->items->count() }} sản phẩm:</div>
                <div class="space-y-2">
                    @foreach ($combo->items as $item)
                        @continue(!$item->product)
                        <div class="flex items-center gap-3 text-sm">
                            <img src="{{ $item->product->cover_image ? asset('storage/'.$item->product->cover_image) : 'https://placehold.co/40x40?text=%F0%9F%8D%BC' }}" class="w-10 h-10 rounded object-cover bg-white" alt="">
                            <a href="{{ route('shop.product', $item->product->slug) }}" class="flex-1 hover:text-pink-500">{{ $item->product->name }} @if($item->variant)<span class="text-gray-400">({{ $item->variant->name }})</span>@endif</a>
                            <span class="text-gray-400">× {{ $item->quantity }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 flex items-baseline gap-3">
                <span class="text-3xl font-bold text-pink-500">@vnd($combo->combo_price)</span>
                @if ($combo->savings > 0)
                    <span class="text-gray-400 line-through">@vnd($combo->original_price)</span>
                    <span class="bg-red-100 text-red-500 text-xs font-semibold px-2 py-1 rounded-full">Tiết kiệm @vnd($combo->savings)</span>
                @endif
            </div>

            <form method="POST" action="{{ route('shop.combo.add', $combo->slug) }}" class="mt-6">
                @csrf
                <button class="w-full bg-pink-500 text-white rounded-lg py-3 font-medium hover:bg-pink-600 disabled:opacity-50" @disabled(!$combo->in_stock)>
                    {{ $combo->in_stock ? '🛒 Thêm combo vào giỏ hàng' : 'Combo tạm hết hàng' }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
