@extends('shop.layouts.app')
@section('title', 'Gợi ý cho bé '.$baby->name)

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <div class="grid lg:grid-cols-4 gap-6">
        <aside class="lg:col-span-1">@include('shop.partials.account-nav')</aside>
        <div class="lg:col-span-3">
            <nav class="text-sm text-gray-500 mb-4">
                <a href="{{ route('shop.account.babies') }}" class="hover:text-pink-500">Bé của tôi</a>
                <span class="mx-1">/</span><span class="text-gray-700">Gợi ý cho {{ $baby->name }}</span>
            </nav>

            <div class="bg-gradient-to-r from-pink-100 to-sky-100 rounded-2xl p-5 mb-6">
                <h1 class="text-xl font-bold text-gray-800">✨ Gợi ý cho bé {{ $baby->name }}</h1>
                <p class="mt-1 text-sm text-gray-600">
                    {{ \App\Models\Product::GENDERS[$baby->gender] ?? '' }} · {{ $baby->age_label }}
                    @if ($ageGroupLabel)
                        — sản phẩm phù hợp giai đoạn <b>{{ $ageGroupLabel }}</b>
                    @endif
                </p>
            </div>

            @if ($products->isEmpty())
                <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">
                    Chưa có sản phẩm phù hợp. Vui lòng bổ sung ngày sinh của bé để nhận gợi ý chính xác hơn.
                </div>
            @else
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                    @foreach ($products as $product)
                        @include('shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
