@extends('shop.layouts.app')
@section('title', 'Flash Sale')
@section('meta_description', 'Flash sale giá sốc các sản phẩm mẹ và bé — số lượng có hạn!')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">
    @if ($flashSale && $items->isNotEmpty())
        <div class="bg-gradient-to-r from-red-500 to-pink-500 rounded-2xl p-6 text-white flex flex-wrap items-center justify-between gap-4"
             x-data="{
                end: new Date('{{ $flashSale->ends_at->toIso8601String() }}').getTime(),
                d:'00',h:'00',m:'00',s:'00',
                tick(){
                    let diff = Math.max(0, this.end - Date.now());
                    let sec = Math.floor(diff/1000);
                    this.d = String(Math.floor(sec/86400)).padStart(2,'0');
                    this.h = String(Math.floor(sec%86400/3600)).padStart(2,'0');
                    this.m = String(Math.floor(sec%3600/60)).padStart(2,'0');
                    this.s = String(sec%60).padStart(2,'0');
                }
             }" x-init="tick(); setInterval(()=>tick(), 1000)">
            <div>
                <div class="text-3xl font-extrabold">⚡ FLASH SALE</div>
                <div class="opacity-90">{{ $flashSale->name }}</div>
            </div>
            <div class="text-center">
                <div class="text-sm opacity-90 mb-1">Kết thúc sau</div>
                <div class="flex gap-2 font-mono font-bold text-xl">
                    <span class="bg-white/20 rounded px-2 py-1" x-text="d"></span>:
                    <span class="bg-white/20 rounded px-2 py-1" x-text="h"></span>:
                    <span class="bg-white/20 rounded px-2 py-1" x-text="m"></span>:
                    <span class="bg-white/20 rounded px-2 py-1" x-text="s"></span>
                </div>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
            @foreach ($items as $item)
                @continue(!$item->product)
                <div class="relative">
                    @include('shop.partials.product-card', ['product' => $item->product])
                    @if ($item->quantity_limit)
                        @php($sold = min(100, (int) round($item->sold_count / max(1,$item->quantity_limit) * 100)))
                        <div class="mt-1 px-1">
                            <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-gradient-to-r from-red-500 to-pink-500" style="width: {{ $sold }}%"></div>
                            </div>
                            <div class="text-xs text-gray-400 mt-0.5">Đã bán {{ $item->sold_count }}/{{ $item->quantity_limit }}</div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <div class="text-center py-20">
            <div class="text-5xl">⚡</div>
            <h1 class="mt-3 text-2xl font-bold text-gray-800">Chưa có Flash Sale đang diễn ra</h1>
            <p class="mt-2 text-gray-500">Hãy quay lại sau để không bỏ lỡ giá sốc nhé!</p>
            <a href="{{ route('shop.catalog') }}" class="inline-block mt-4 bg-pink-500 text-white rounded-lg px-5 py-2.5">Xem sản phẩm</a>
        </div>
    @endif
</div>
@endsection
