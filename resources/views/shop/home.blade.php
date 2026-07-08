@extends('shop.layouts.app')
@section('title', 'Trang chủ')

@section('content')
<div class="max-w-7xl mx-auto px-4">
    {{-- Hero --}}
    <section class="mt-6 rounded-3xl bg-gradient-to-r from-pink-100 via-rose-50 to-sky-100 p-8 md:p-12">
        <div class="max-w-lg">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800 leading-tight">
                Yêu thương trọn vẹn <br>cho bé yêu 👶
            </h1>
            <p class="mt-3 text-gray-600">Tã, sữa, thời trang & đồ chơi chính hãng. Giao nhanh toàn quốc, freeship đơn từ 500k.</p>
            <a href="{{ route('shop.catalog') }}" class="inline-block mt-5 bg-pink-500 text-white rounded-full px-6 py-3 font-medium hover:bg-pink-600">
                Mua sắm ngay
            </a>
        </div>
    </section>

    {{-- Categories --}}
    @if ($rootCategories->isNotEmpty())
        <section class="mt-10">
            <h2 class="text-lg font-bold mb-4">Danh mục nổi bật</h2>
            <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-8 gap-3">
                @foreach ($rootCategories as $cat)
                    <a href="{{ route('shop.category', $cat->slug) }}"
                       class="flex flex-col items-center gap-2 bg-white rounded-2xl border border-gray-100 p-3 hover:shadow-sm text-center">
                        <div class="w-12 h-12 rounded-full bg-pink-50 flex items-center justify-center text-2xl">
                            {{ ['🧸','👕','🍼','🥣','🚼','🧴','👟','🎁'][$loop->index % 8] }}
                        </div>
                        <span class="text-xs text-gray-600 line-clamp-2">{{ $cat->name }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Featured --}}
    @if ($featured->isNotEmpty())
        <section class="mt-10">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold">✨ Sản phẩm nổi bật</h2>
                <a href="{{ route('shop.catalog') }}" class="text-sm text-pink-500">Xem tất cả →</a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach ($featured as $product)
                    @include('shop.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </section>
    @endif

    {{-- New arrivals --}}
    @if ($newArrivals->isNotEmpty())
        <section class="mt-10 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold">🆕 Hàng mới về</h2>
                <a href="{{ route('shop.catalog', ['sort' => 'latest']) }}" class="text-sm text-pink-500">Xem tất cả →</a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach ($newArrivals as $product)
                    @include('shop.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
