@extends('shop.layouts.app')
@section('title', 'Combo tiết kiệm')
@section('meta_description', 'Các combo sản phẩm mẹ và bé với giá ưu đãi khi mua theo bộ.')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold text-gray-800">🎉 Combo tiết kiệm</h1>
    <p class="mt-1 text-gray-600">Mua theo bộ, tiết kiệm hơn mua lẻ.</p>

    @if ($combos->isEmpty())
        <div class="mt-8 bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">Chưa có combo nào.</div>
    @else
        <div class="mt-6 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($combos as $combo)
                <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden flex flex-col">
                    <a href="{{ route('shop.combo.show', $combo->slug) }}" class="block aspect-[16/9] bg-gray-50 overflow-hidden relative">
                        <img src="{{ $combo->image ? asset('storage/'.$combo->image) : 'https://images.unsplash.com/photo-1555252333-9f8e92e65df9?w=480&h=270&fit=crop&auto=format' }}" class="w-full h-full object-cover" alt="{{ $combo->name }}">
                        @if ($combo->savings_percent > 0)
                            <span class="absolute top-2 left-2 bg-red-500 text-white text-xs font-semibold px-2 py-1 rounded-full">-{{ $combo->savings_percent }}%</span>
                        @endif
                    </a>
                    <div class="p-4 flex flex-col flex-1">
                        <a href="{{ route('shop.combo.show', $combo->slug) }}" class="font-bold text-gray-800 hover:text-pink-500">{{ $combo->name }}</a>
                        <p class="mt-1 text-sm text-gray-500 line-clamp-2 flex-1">{{ $combo->description }}</p>
                        <div class="mt-2 text-xs text-gray-400">{{ $combo->items->count() }} sản phẩm trong combo</div>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-pink-500 font-bold text-lg">@vnd($combo->combo_price)</span>
                            @if ($combo->savings > 0)
                                <span class="text-sm text-gray-400 line-through">@vnd($combo->original_price)</span>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('shop.combo.add', $combo->slug) }}" class="mt-3">
                            @csrf
                            <button class="w-full bg-pink-500 text-white rounded-lg py-2 text-sm hover:bg-pink-600 disabled:opacity-50" @disabled(!$combo->in_stock)>
                                {{ $combo->in_stock ? '🛒 Thêm combo vào giỏ' : 'Hết hàng' }}
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
