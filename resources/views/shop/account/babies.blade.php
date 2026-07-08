@extends('shop.layouts.app')
@section('title', 'Bé của tôi')

@php($genders = \App\Models\Product::GENDERS)

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <div class="grid lg:grid-cols-4 gap-6">
        <aside class="lg:col-span-1">@include('shop.partials.account-nav')</aside>
        <div class="lg:col-span-3" x-data="{ showForm: {{ $errors->any() ? 'true' : 'false' }} }">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h1 class="text-xl font-bold">👶 Bé của tôi</h1>
                    <p class="text-sm text-gray-500">Thêm hồ sơ bé để nhận gợi ý sản phẩm phù hợp theo từng giai đoạn.</p>
                </div>
                <button @click="showForm=!showForm" class="text-sm bg-pink-500 text-white rounded-lg px-4 py-2 shrink-0">+ Thêm bé</button>
            </div>

            {{-- Form thêm bé --}}
            <div x-show="showForm" x-cloak class="bg-white rounded-2xl border border-gray-100 p-5 mb-4">
                <form method="POST" action="{{ route('shop.account.babies.store') }}" class="grid sm:grid-cols-2 gap-3">
                    @csrf
                    <input name="name" required placeholder="Tên bé *" value="{{ old('name') }}" class="rounded-lg border-gray-200 text-sm">
                    <select name="gender" class="rounded-lg border-gray-200 text-sm">
                        @foreach ($genders as $val => $label)
                            <option value="{{ $val }}" @selected(old('gender')===$val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <label class="text-sm text-gray-500">Ngày sinh
                        <input name="birthday" type="date" value="{{ old('birthday') }}" class="mt-1 w-full rounded-lg border-gray-200 text-sm">
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="text-sm text-gray-500">Chiều cao (cm)
                            <input name="height" type="number" step="0.1" value="{{ old('height') }}" class="mt-1 w-full rounded-lg border-gray-200 text-sm">
                        </label>
                        <label class="text-sm text-gray-500">Cân nặng (kg)
                            <input name="weight" type="number" step="0.01" value="{{ old('weight') }}" class="mt-1 w-full rounded-lg border-gray-200 text-sm">
                        </label>
                    </div>
                    <input name="note" placeholder="Ghi chú (dị ứng, sở thích...)" value="{{ old('note') }}" class="sm:col-span-2 rounded-lg border-gray-200 text-sm">
                    <div class="sm:col-span-2 flex gap-2">
                        <button class="bg-pink-500 text-white rounded-lg px-5 py-2 text-sm">Lưu hồ sơ</button>
                        <button type="button" @click="showForm=false" class="bg-gray-100 rounded-lg px-5 py-2 text-sm">Hủy</button>
                    </div>
                </form>
            </div>

            @if ($profiles->isEmpty())
                <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">Chưa có hồ sơ bé nào.</div>
            @else
                <div class="grid sm:grid-cols-2 gap-4">
                    @foreach ($profiles as $baby)
                        <div class="bg-white rounded-2xl border border-gray-100 p-5" x-data="{ editing: false }">
                            <div x-show="!editing">
                                <div class="flex items-center gap-3">
                                    <div class="w-12 h-12 rounded-full bg-pink-100 flex items-center justify-center text-2xl">
                                        {{ $baby->gender === 'boy' ? '👦' : ($baby->gender === 'girl' ? '👧' : '🍼') }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-gray-800">{{ $baby->name }}</div>
                                        <div class="text-sm text-gray-500">{{ $genders[$baby->gender] ?? '' }} · {{ $baby->age_label }}</div>
                                    </div>
                                </div>
                                <div class="mt-3 text-sm text-gray-500 flex flex-wrap gap-x-4">
                                    @if ($baby->birthday)<span>🎂 {{ $baby->birthday->format('d/m/Y') }}</span>@endif
                                    @if ($baby->height)<span>📏 {{ rtrim(rtrim($baby->height, '0'), '.') }} cm</span>@endif
                                    @if ($baby->weight)<span>⚖️ {{ rtrim(rtrim($baby->weight, '0'), '.') }} kg</span>@endif
                                </div>
                                @if ($baby->note)<p class="mt-2 text-sm text-gray-400">{{ $baby->note }}</p>@endif
                                <div class="mt-4 flex items-center gap-2">
                                    <a href="{{ route('shop.account.babies.recommendations', $baby) }}" class="text-sm bg-sky-500 text-white rounded-lg px-4 py-2">✨ Gợi ý cho bé</a>
                                    <button @click="editing=true" class="text-sm bg-gray-100 rounded-lg px-4 py-2">Sửa</button>
                                    <form method="POST" action="{{ route('shop.account.babies.destroy', $baby) }}" onsubmit="return confirm('Xóa hồ sơ bé?')">
                                        @csrf @method('DELETE')
                                        <button class="text-sm text-red-400 hover:text-red-600 px-2">Xóa</button>
                                    </form>
                                </div>
                            </div>

                            {{-- Form sửa --}}
                            <form x-show="editing" x-cloak method="POST" action="{{ route('shop.account.babies.update', $baby) }}" class="grid grid-cols-2 gap-3">
                                @csrf @method('PATCH')
                                <input name="name" required value="{{ $baby->name }}" class="col-span-2 rounded-lg border-gray-200 text-sm">
                                <select name="gender" class="rounded-lg border-gray-200 text-sm">
                                    @foreach ($genders as $val => $label)
                                        <option value="{{ $val }}" @selected($baby->gender===$val)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <input name="birthday" type="date" value="{{ optional($baby->birthday)->format('Y-m-d') }}" class="rounded-lg border-gray-200 text-sm">
                                <input name="height" type="number" step="0.1" value="{{ $baby->height }}" placeholder="Cao (cm)" class="rounded-lg border-gray-200 text-sm">
                                <input name="weight" type="number" step="0.01" value="{{ $baby->weight }}" placeholder="Nặng (kg)" class="rounded-lg border-gray-200 text-sm">
                                <input name="note" value="{{ $baby->note }}" placeholder="Ghi chú" class="col-span-2 rounded-lg border-gray-200 text-sm">
                                <div class="col-span-2 flex gap-2">
                                    <button class="bg-pink-500 text-white rounded-lg px-5 py-2 text-sm">Lưu</button>
                                    <button type="button" @click="editing=false" class="bg-gray-100 rounded-lg px-5 py-2 text-sm">Hủy</button>
                                </div>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
