@extends('shop.layouts.app')
@section('title', $category?->name ?? 'Sản phẩm')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    {{-- Breadcrumb --}}
    <nav class="text-sm text-gray-500 mb-4">
        <a href="{{ route('shop.home') }}" class="hover:text-pink-500">Trang chủ</a>
        <span class="mx-1">/</span>
        @if ($category)
            @if ($category->parent)
                <a href="{{ route('shop.category', $category->parent->slug) }}" class="hover:text-pink-500">{{ $category->parent->name }}</a>
                <span class="mx-1">/</span>
            @endif
            <span class="text-gray-700">{{ $category->name }}</span>
        @else
            <span class="text-gray-700">Tất cả sản phẩm</span>
        @endif
    </nav>

    <div class="flex flex-col lg:flex-row gap-6">
        {{-- Filter sidebar --}}
        <aside class="lg:w-64 shrink-0">
            <form method="GET" class="bg-white rounded-2xl border border-gray-100 p-4 space-y-5 text-sm sticky top-24">
                @if (!empty($filters['q']))<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif
                <div>
                    <h3 class="font-semibold mb-2">Độ tuổi</h3>
                    <div class="space-y-1">
                        @foreach ($ageGroups as $key => $label)
                            <label class="flex items-center gap-2">
                                <input type="radio" name="age" value="{{ $key }}" class="text-pink-500"
                                       @checked(($filters['age'] ?? '') === $key)>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                        <label class="flex items-center gap-2 text-gray-400">
                            <input type="radio" name="age" value="" @checked(empty($filters['age']))> Tất cả
                        </label>
                    </div>
                </div>

                <div>
                    <h3 class="font-semibold mb-2">Giới tính</h3>
                    <div class="space-y-1">
                        @foreach ($genders as $key => $label)
                            <label class="flex items-center gap-2">
                                <input type="radio" name="gender" value="{{ $key }}" class="text-pink-500"
                                       @checked(($filters['gender'] ?? '') === $key)>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                        <label class="flex items-center gap-2 text-gray-400">
                            <input type="radio" name="gender" value="" @checked(empty($filters['gender']))> Tất cả
                        </label>
                    </div>
                </div>

                @if ($brands->isNotEmpty())
                    <div>
                        <h3 class="font-semibold mb-2">Thương hiệu</h3>
                        <div class="space-y-1 max-h-40 overflow-auto">
                            @foreach ($brands as $brand)
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" name="brand[]" value="{{ $brand->id }}" class="rounded text-pink-500"
                                           @checked(in_array((string)$brand->id, (array)($filters['brand'] ?? [])))>
                                    <span>{{ $brand->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div>
                    <h3 class="font-semibold mb-2">Khoảng giá</h3>
                    <div class="flex items-center gap-2">
                        <input type="number" name="min_price" placeholder="Từ" value="{{ $filters['min_price'] ?? '' }}"
                               class="w-full rounded-lg border-gray-200 text-sm">
                        <span>-</span>
                        <input type="number" name="max_price" placeholder="Đến" value="{{ $filters['max_price'] ?? '' }}"
                               class="w-full rounded-lg border-gray-200 text-sm">
                    </div>
                </div>

                <div class="flex gap-2">
                    <button class="flex-1 bg-pink-500 text-white rounded-lg py-2">Lọc</button>
                    <a href="{{ $category ? route('shop.category', $category->slug) : route('shop.catalog') }}"
                       class="flex-1 text-center bg-gray-100 rounded-lg py-2">Xóa lọc</a>
                </div>
            </form>
        </aside>

        {{-- Product grid --}}
        <div class="flex-1">
            <div class="flex items-center justify-between mb-4">
                <h1 class="text-xl font-bold">{{ $category?->name ?? 'Tất cả sản phẩm' }}
                    <span class="text-sm font-normal text-gray-400">({{ $products->total() }} sản phẩm)</span>
                </h1>
                <form method="GET" onchange="this.submit()">
                    @foreach (\Illuminate\Support\Arr::except($filters, 'sort') as $k => $v)
                        @if (is_array($v)) @foreach ($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach
                        @else <input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
                    @endforeach
                    <select name="sort" class="rounded-lg border-gray-200 text-sm">
                        <option value="latest" @selected(($filters['sort'] ?? '')==='latest')>Mới nhất</option>
                        <option value="popular" @selected(($filters['sort'] ?? '')==='popular')>Bán chạy</option>
                        <option value="price_asc" @selected(($filters['sort'] ?? '')==='price_asc')>Giá tăng dần</option>
                        <option value="price_desc" @selected(($filters['sort'] ?? '')==='price_desc')>Giá giảm dần</option>
                        <option value="name" @selected(($filters['sort'] ?? '')==='name')>Tên A-Z</option>
                    </select>
                </form>
            </div>

            @if ($products->isEmpty())
                <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">
                    Không tìm thấy sản phẩm phù hợp.
                </div>
            @else
                <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-4">
                    @foreach ($products as $product)
                        @include('shop.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
                <div class="mt-6">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
