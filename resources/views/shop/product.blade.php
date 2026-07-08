@extends('shop.layouts.app')
@section('title', $product->name)
@section('meta_description', Str::limit(strip_tags($product->short_description ?? $product->description), 150))

@php
    $variants = $product->variants->where('is_active', true)->values();
    $gallery = $product->images->pluck('path')->map(fn($p) => asset('storage/'.$p))->values();
    if ($product->cover_image) $gallery->prepend(asset('storage/'.$product->cover_image));
    if ($gallery->isEmpty()) $gallery->push('https://placehold.co/600x600?text=%F0%9F%8D%BC');
@endphp

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6"
     x-data="{
        variants: {{ $variants->map(fn($v) => ['id'=>$v->id,'name'=>$v->name,'price'=>$v->effective_price,'stock'=>$v->stock])->toJson() }},
        selected: {{ $variants->count() === 1 ? $variants->first()->id : 'null' }},
        qty: 1,
        cover: '{{ $gallery->first() }}',
        get current() { return this.variants.find(v => v.id === this.selected) },
        get price() { return this.current ? this.current.price : {{ $product->effective_price }} },
        get maxStock() { return this.current ? this.current.stock : 99 },
        fmt(n){ return new Intl.NumberFormat('vi-VN').format(n) + ' ₫' },
        async add() {
            if (this.variants.length && !this.selected) { alert('Vui lòng chọn phân loại'); return; }
            const ok = await window.addToCart({{ $product->id }}, this.selected, this.qty);
            if (ok) { window.dispatchEvent(new CustomEvent('cart-updated')); alert('Đã thêm vào giỏ hàng!'); }
        }
     }">
    <nav class="text-sm text-gray-500 mb-4">
        <a href="{{ route('shop.home') }}" class="hover:text-pink-500">Trang chủ</a>
        <span class="mx-1">/</span>
        <a href="{{ route('shop.category', $product->category->slug) }}" class="hover:text-pink-500">{{ $product->category->name }}</a>
        <span class="mx-1">/</span><span class="text-gray-700">{{ $product->name }}</span>
    </nav>

    <div class="grid md:grid-cols-2 gap-8">
        {{-- Gallery --}}
        <div>
            <div class="aspect-square bg-white rounded-2xl border border-gray-100 overflow-hidden">
                <img :src="cover" alt="{{ $product->name }}" class="w-full h-full object-cover">
            </div>
            @if ($gallery->count() > 1)
                <div class="flex gap-2 mt-3">
                    @foreach ($gallery as $img)
                        <button type="button" @click="cover='{{ $img }}'"
                                class="w-16 h-16 rounded-lg overflow-hidden border-2"
                                :class="cover==='{{ $img }}' ? 'border-pink-400' : 'border-transparent'">
                            <img src="{{ $img }}" class="w-full h-full object-cover" alt="">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Info --}}
        <div>
            <div class="flex items-start justify-between gap-3">
                <h1 class="text-2xl font-bold text-gray-800">{{ $product->name }}</h1>
                <button type="button"
                        x-data="wishlistHeart({{ $product->id }}, null, {{ in_array($product->id, $wishlistProductIds ?? []) ? 'true' : 'false' }})"
                        @click="toggle()"
                        class="shrink-0 w-10 h-10 rounded-full border border-gray-200 flex items-center justify-center text-xl hover:bg-pink-50"
                        :class="active ? 'text-pink-500 border-pink-200' : 'text-gray-300'"
                        title="Yêu thích">
                    <span x-text="active ? '♥' : '♡'"></span>
                </button>
            </div>
            <div class="mt-2 text-sm text-gray-500 flex flex-wrap gap-x-4 gap-y-1">
                @if ($product->brand)<span>Thương hiệu: <b class="text-gray-700">{{ $product->brand->name }}</b></span>@endif
                <span>Giới tính: {{ \App\Models\Product::GENDERS[$product->gender] ?? '' }}</span>
                @if ($product->age_group)<span>Độ tuổi: {{ \App\Models\Product::AGE_GROUPS[$product->age_group] ?? '' }}</span>@endif
            </div>

            <div class="mt-4 flex items-baseline gap-3">
                <span class="text-3xl font-bold text-pink-500" x-text="fmt(price)"></span>
                @if ($product->has_discount)
                    <span class="text-gray-400 line-through">@vnd($product->price)</span>
                    <span class="bg-red-100 text-red-500 text-xs font-semibold px-2 py-1 rounded-full">-{{ $product->discount_percent }}%</span>
                @endif
            </div>

            @if ($product->short_description)
                <p class="mt-4 text-gray-600">{{ $product->short_description }}</p>
            @endif

            {{-- Variants --}}
            @if ($variants->count())
                <div class="mt-5">
                    <div class="flex items-center justify-between mb-2">
                        <div class="text-sm font-semibold">Phân loại</div>
                        <a href="{{ route('shop.size-guide') }}" class="text-xs text-sky-600 hover:underline">📏 Hướng dẫn chọn size</a>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($variants as $v)
                            <button type="button" @click="selected={{ $v->id }}"
                                    class="px-4 py-2 rounded-lg border text-sm"
                                    :class="selected==={{ $v->id }} ? 'border-pink-400 bg-pink-50 text-pink-600' : 'border-gray-200'"
                                    @if($v->stock <= 0) disabled @endif>
                                {{ $v->name ?? ('#'.$v->sku) }}
                                @if($v->stock <= 0)<span class="text-xs text-gray-400">(hết)</span>@endif
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Quantity + Add --}}
            <div class="mt-6 flex items-center gap-3">
                <div class="flex items-center border border-gray-200 rounded-lg">
                    <button type="button" @click="qty = Math.max(1, qty-1)" class="px-3 py-2">−</button>
                    <input type="text" x-model="qty" class="w-12 text-center border-0 focus:ring-0 p-0">
                    <button type="button" @click="qty = Math.min(maxStock, qty+1)" class="px-3 py-2">+</button>
                </div>
                <button type="button" @click="add()"
                        class="flex-1 bg-pink-500 text-white rounded-lg py-3 font-medium hover:bg-pink-600 disabled:opacity-50"
                        @if(!$product->in_stock) disabled @endif>
                    🛒 Thêm vào giỏ hàng
                </button>
            </div>
            <div class="mt-2 text-sm text-gray-500" x-show="current">
                Còn lại: <span x-text="maxStock"></span> sản phẩm
            </div>

            @unless ($product->in_stock)
                <div class="mt-4 border border-amber-200 bg-amber-50/60 rounded-xl p-4">
                    <div class="text-sm font-medium text-amber-800 mb-2">🔔 Hết hàng — nhận thông báo khi có hàng lại</div>
                    <form method="POST" action="{{ route('shop.product.restock-notify', $product->slug) }}" class="flex flex-wrap gap-2">
                        @csrf
                        <input type="hidden" name="variant_id" :value="selected">
                        <input name="email" type="email" required value="{{ auth()->user()->email ?? '' }}"
                               placeholder="Email của bạn" class="flex-1 min-w-[200px] rounded-lg border-gray-200 text-sm">
                        <button class="bg-amber-500 text-white rounded-lg px-4 py-2 text-sm hover:bg-amber-600">Báo tôi khi có hàng</button>
                    </form>
                </div>
            @endunless

            {{-- Đăng ký giao hàng định kỳ --}}
            <div class="mt-5 border border-dashed border-sky-200 rounded-xl p-4 bg-sky-50/50" x-data="{ open: false }">
                <button type="button" @click="open=!open" class="flex items-center justify-between w-full text-sm font-medium text-sky-700">
                    <span>🔁 Đăng ký giao hàng định kỳ (tiện lợi, khỏi lo hết hàng)</span>
                    <span x-text="open ? '−' : '+'"></span>
                </button>
                <form x-show="open" x-cloak method="POST" action="{{ route('shop.account.subscriptions.store') }}" class="mt-3 flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="variant_id" :value="selected">
                    <input type="hidden" name="quantity" :value="qty">
                    <select name="interval" class="rounded-lg border-gray-200 text-sm">
                        @foreach (\App\Models\Subscription::INTERVALS as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="bg-sky-500 text-white rounded-lg px-4 py-2 text-sm hover:bg-sky-600">Đăng ký định kỳ</button>
                    @guest<span class="text-xs text-gray-400">(cần đăng nhập)</span>@endguest
                </form>
            </div>
        </div>
    </div>

    {{-- Description --}}
    @if ($product->description)
        <div class="mt-10 bg-white rounded-2xl border border-gray-100 p-6">
            <h2 class="text-lg font-bold mb-3">Mô tả sản phẩm</h2>
            <div class="prose max-w-none text-gray-700">{!! $product->description !!}</div>
        </div>
    @endif

    {{-- Related --}}
    @if ($related->isNotEmpty())
        <div class="mt-10">
            <h2 class="text-lg font-bold mb-4">Sản phẩm liên quan</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach ($related as $product)
                    @include('shop.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
