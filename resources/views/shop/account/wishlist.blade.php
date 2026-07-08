@extends('shop.layouts.app')
@section('title', 'Yêu thích & Quà tặng')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <div class="grid lg:grid-cols-4 gap-6">
        <aside class="lg:col-span-1">@include('shop.partials.account-nav')</aside>
        <div class="lg:col-span-3 space-y-8">

            {{-- Danh sách yêu thích --}}
            <section>
                <h1 class="text-xl font-bold mb-4">💗 Sản phẩm yêu thích</h1>
                @if ($default->items->isEmpty())
                    <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">
                        Chưa có sản phẩm yêu thích nào. Nhấn ♡ trên sản phẩm để lưu lại nhé.
                    </div>
                @else
                    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
                        @foreach ($default->items as $item)
                            @continue(!$item->product)
                            <div class="bg-white rounded-2xl border border-gray-100 p-3 flex gap-3">
                                <a href="{{ route('shop.product', $item->product->slug) }}" class="w-20 h-20 rounded-lg bg-gray-50 overflow-hidden shrink-0">
                                    <img src="{{ $item->product->cover_image ? asset('storage/'.$item->product->cover_image) : 'https://placehold.co/80x80?text=%F0%9F%8D%BC' }}" class="w-full h-full object-cover" alt="">
                                </a>
                                <div class="flex-1 min-w-0">
                                    <a href="{{ route('shop.product', $item->product->slug) }}" class="text-sm font-medium text-gray-700 line-clamp-2 hover:text-pink-500">{{ $item->product->name }}</a>
                                    <div class="text-pink-500 font-bold text-sm mt-1">@vnd($item->product->effective_price)</div>
                                    <div class="flex flex-wrap items-center gap-2 mt-2">
                                        <button type="button" onclick="addToCart({{ $item->product->id }}, {{ $item->product_variant_id ?? 'null' }}, 1)"
                                                class="text-xs bg-pink-500 text-white rounded-lg px-3 py-1.5"
                                                @if(!$item->product->in_stock) disabled @endif>🛒 Thêm giỏ</button>
                                        @if ($registries->isNotEmpty())
                                            <form method="POST" action="{{ route('shop.wishlist.add') }}" class="flex items-center gap-1">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $item->product_id }}">
                                                <select name="wishlist_id" class="text-xs rounded-lg border-gray-200 py-1">
                                                    @foreach ($registries as $r)
                                                        <option value="{{ $r->id }}">{{ $r->name }}</option>
                                                    @endforeach
                                                </select>
                                                <button class="text-xs text-sky-600 hover:underline">+ Quà tặng</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('shop.wishlist.item.remove', $item) }}">
                                            @csrf @method('DELETE')
                                            <button class="text-xs text-red-400 hover:text-red-600">Xóa</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Danh sách quà tặng (Registry) --}}
            <section x-data="{ showForm: false }">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold">🎁 Danh sách quà tặng</h2>
                    <button @click="showForm=!showForm" class="text-sm bg-sky-500 text-white rounded-lg px-4 py-2">+ Tạo danh sách</button>
                </div>
                <p class="text-sm text-gray-500 mb-3">Tạo danh sách quà cho tiệc đầy tháng, sinh nhật... rồi chia sẻ link cho người thân cùng chọn quà.</p>

                <div x-show="showForm" x-cloak class="bg-white rounded-2xl border border-gray-100 p-5 mb-4">
                    <form method="POST" action="{{ route('shop.registry.store') }}" class="grid sm:grid-cols-2 gap-3">
                        @csrf
                        <input name="name" required placeholder="Tên danh sách (VD: Đầy tháng bé Bơ) *" value="{{ old('name') }}" class="rounded-lg border-gray-200 text-sm">
                        <input name="event_date" type="date" value="{{ old('event_date') }}" class="rounded-lg border-gray-200 text-sm">
                        <textarea name="description" placeholder="Lời nhắn / mô tả" class="sm:col-span-2 rounded-lg border-gray-200 text-sm" rows="2">{{ old('description') }}</textarea>
                        <div class="sm:col-span-2 flex gap-2">
                            <button class="bg-sky-500 text-white rounded-lg px-5 py-2 text-sm">Tạo</button>
                            <button type="button" @click="showForm=false" class="bg-gray-100 rounded-lg px-5 py-2 text-sm">Hủy</button>
                        </div>
                    </form>
                </div>

                @if ($registries->isEmpty())
                    <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-400">Chưa có danh sách quà tặng nào.</div>
                @else
                    <div class="space-y-3">
                        @foreach ($registries as $r)
                            <div class="bg-white rounded-2xl border border-gray-100 p-4"
                                 x-data="{ copied: false, link: '{{ route('shop.registry.public', $r->share_token) }}' }">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <div class="font-semibold text-gray-800">{{ $r->name }}</div>
                                        <div class="text-xs text-gray-400">
                                            {{ $r->items_count }} sản phẩm
                                            @if ($r->event_date) · 📅 {{ $r->event_date->format('d/m/Y') }} @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('shop.registry.public', $r->share_token) }}" target="_blank" class="text-xs bg-gray-100 rounded-lg px-3 py-1.5">Xem</a>
                                        <button type="button" @click="navigator.clipboard.writeText(link); copied=true; setTimeout(()=>copied=false,1500)"
                                                class="text-xs bg-sky-500 text-white rounded-lg px-3 py-1.5">
                                            <span x-text="copied ? '✓ Đã copy' : '🔗 Copy link'"></span>
                                        </button>
                                        <form method="POST" action="{{ route('shop.registry.destroy', $r) }}" onsubmit="return confirm('Xóa danh sách này?')">
                                            @csrf @method('DELETE')
                                            <button class="text-xs text-red-400 hover:text-red-600">Xóa</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

        </div>
    </div>
</div>
@endsection
