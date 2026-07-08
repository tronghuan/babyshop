@php($hasVariants = $product->variants->where('is_active', true)->isNotEmpty())
<div class="group bg-white rounded-2xl border border-gray-100 overflow-hidden hover:shadow-md transition">
    <a href="{{ route('shop.product', $product->slug) }}" class="block relative">
        <div class="aspect-square bg-gray-50 overflow-hidden">
            <img src="{{ $product->cover_image ? asset('storage/'.$product->cover_image) : 'https://placehold.co/400x400?text=%F0%9F%8D%BC' }}"
                 alt="{{ $product->name }}"
                 class="w-full h-full object-cover group-hover:scale-105 transition">
        </div>
        @if ($product->has_discount)
            <span class="absolute top-2 left-2 bg-red-500 text-white text-xs font-semibold px-2 py-1 rounded-full">
                -{{ $product->discount_percent }}%
            </span>
        @endif
        @if (!$product->in_stock)
            <span class="absolute bottom-2 left-2 bg-gray-700 text-white text-xs px-2 py-1 rounded-full">Hết hàng</span>
        @endif
    </a>
    {{-- Nút yêu thích --}}
    <button type="button"
            x-data="wishlistHeart({{ $product->id }}, null, {{ in_array($product->id, $wishlistProductIds ?? []) ? 'true' : 'false' }})"
            @click.prevent="toggle()"
            class="absolute top-2 right-2 w-8 h-8 rounded-full bg-white/90 shadow flex items-center justify-center text-lg hover:scale-110 transition"
            :class="active ? 'text-pink-500' : 'text-gray-300'"
            title="Yêu thích">
        <span x-text="active ? '♥' : '♡'"></span>
    </button>
    <div class="p-3">
        <a href="{{ route('shop.product', $product->slug) }}" class="block text-sm text-gray-700 line-clamp-2 min-h-[2.5rem] hover:text-pink-500">
            {{ $product->name }}
        </a>
        <div class="mt-2 flex items-baseline gap-2">
            <span class="text-pink-500 font-bold">@vnd($product->effective_price)</span>
            @if ($product->has_discount)
                <span class="text-xs text-gray-400 line-through">@vnd($product->price)</span>
            @endif
        </div>
        <div class="mt-3">
            @if ($hasVariants)
                <a href="{{ route('shop.product', $product->slug) }}"
                   class="block text-center text-sm border border-pink-300 text-pink-500 rounded-lg py-1.5 hover:bg-pink-50">
                    Chọn phân loại
                </a>
            @else
                <button type="button" onclick="addToCart({{ $product->id }}, null, 1)"
                        class="w-full text-sm bg-pink-500 text-white rounded-lg py-1.5 hover:bg-pink-600 disabled:opacity-50"
                        @if(!$product->in_stock) disabled @endif>
                    🛒 Thêm vào giỏ
                </button>
            @endif
        </div>
    </div>
</div>
