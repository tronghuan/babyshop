@extends('shop.layouts.app')
@section('title', 'Hướng dẫn chọn size')
@section('meta_description', 'Bảng hướng dẫn chọn size quần áo, giày dép cho bé theo độ tuổi, chiều cao và cân nặng.')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-8">
    <nav class="text-sm text-gray-500 mb-4">
        <a href="{{ route('shop.home') }}" class="hover:text-pink-500">Trang chủ</a>
        <span class="mx-1">/</span><span class="text-gray-700">Hướng dẫn chọn size</span>
    </nav>

    <h1 class="text-2xl font-bold text-gray-800">📏 Hướng dẫn chọn size cho bé</h1>
    <p class="mt-2 text-gray-600">Bảng size tham khảo theo độ tuổi, chiều cao và cân nặng. Nếu bé nằm giữa hai size, mẹ nên chọn size lớn hơn để bé thoải mái nhé.</p>

    @forelse ($guides as $guide)
        <div class="mt-8 bg-white rounded-2xl border border-gray-100 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap items-center gap-3">
                <h2 class="text-lg font-bold text-gray-800">{{ $guide->title }}</h2>
                <span class="text-xs px-2 py-1 rounded-full bg-pink-50 text-pink-600">{{ $guide->gender_label }}</span>
                @if ($guide->category)
                    <a href="{{ route('shop.category', $guide->category->slug) }}" class="text-xs px-2 py-1 rounded-full bg-sky-50 text-sky-600 hover:bg-sky-100">
                        {{ $guide->category->name }}
                    </a>
                @endif
            </div>
            @if ($guide->description)
                <p class="px-5 pt-4 text-sm text-gray-600">{{ $guide->description }}</p>
            @endif
            <div class="p-5 overflow-x-auto">
                @if (!empty($guide->rows))
                    <table class="w-full text-sm border-collapse">
                        <thead>
                            <tr class="text-left text-gray-500 border-b border-gray-100">
                                <th class="py-2 pr-4 font-semibold">Size</th>
                                <th class="py-2 pr-4 font-semibold">Độ tuổi</th>
                                <th class="py-2 pr-4 font-semibold">Chiều cao</th>
                                <th class="py-2 pr-4 font-semibold">Cân nặng</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($guide->rows as $row)
                                <tr class="border-b border-gray-50">
                                    <td class="py-2 pr-4 font-semibold text-pink-500">{{ $row['size'] ?? '—' }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $row['age'] ?? '—' }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $row['height'] ?? '—' }}</td>
                                    <td class="py-2 pr-4 text-gray-700">{{ $row['weight'] ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="text-sm text-gray-400">Chưa có dữ liệu bảng size.</p>
                @endif
            </div>
        </div>
    @empty
        <div class="mt-8 bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-400">
            Chưa có hướng dẫn chọn size nào.
        </div>
    @endforelse
</div>
@endsection
