@extends('shop.layouts.app')
@section('title', 'Sổ địa chỉ')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <div class="grid lg:grid-cols-4 gap-6">
        <aside class="lg:col-span-1">@include('shop.partials.account-nav')</aside>
        <div class="lg:col-span-3" x-data="{ showForm: {{ $errors->any() ? 'true' : 'false' }} }">
            <div class="flex items-center justify-between mb-4">
                <h1 class="text-xl font-bold">Sổ địa chỉ</h1>
                <button @click="showForm=!showForm" class="text-sm bg-pink-500 text-white rounded-lg px-4 py-2">+ Thêm địa chỉ</button>
            </div>

            {{-- Form thêm --}}
            <div x-show="showForm" x-cloak class="bg-white rounded-2xl border border-gray-100 p-5 mb-4">
                <form method="POST" action="{{ route('shop.account.addresses.store') }}" class="grid sm:grid-cols-2 gap-3">
                    @csrf
                    <input name="label" placeholder="Nhãn (Nhà riêng, Cơ quan...)" value="{{ old('label') }}" class="rounded-lg border-gray-200 text-sm">
                    <input name="receiver_name" required placeholder="Họ tên người nhận *" value="{{ old('receiver_name') }}" class="rounded-lg border-gray-200 text-sm">
                    <input name="phone" required placeholder="Số điện thoại *" value="{{ old('phone') }}" class="rounded-lg border-gray-200 text-sm">
                    <input name="province" required placeholder="Tỉnh/Thành *" value="{{ old('province') }}" class="rounded-lg border-gray-200 text-sm">
                    <input name="district" required placeholder="Quận/Huyện *" value="{{ old('district') }}" class="rounded-lg border-gray-200 text-sm">
                    <input name="ward" required placeholder="Phường/Xã *" value="{{ old('ward') }}" class="rounded-lg border-gray-200 text-sm">
                    <input name="address_line" required placeholder="Địa chỉ cụ thể *" value="{{ old('address_line') }}" class="sm:col-span-2 rounded-lg border-gray-200 text-sm">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default" value="1" class="rounded text-pink-500"> Đặt làm mặc định</label>
                    <div class="sm:col-span-2 flex gap-2">
                        <button class="bg-pink-500 text-white rounded-lg px-5 py-2 text-sm">Lưu địa chỉ</button>
                        <button type="button" @click="showForm=false" class="bg-gray-100 rounded-lg px-5 py-2 text-sm">Hủy</button>
                    </div>
                </form>
            </div>

            @if ($addresses->isEmpty())
                <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">Chưa có địa chỉ nào.</div>
            @else
                <div class="grid sm:grid-cols-2 gap-3">
                    @foreach ($addresses as $a)
                        <div class="bg-white rounded-2xl border border-gray-100 p-4">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-semibold">{{ $a->label ?? 'Địa chỉ' }}</span>
                                @if ($a->is_default)<span class="text-xs bg-pink-100 text-pink-600 px-2 py-0.5 rounded-full">Mặc định</span>@endif
                            </div>
                            <div class="text-sm">{{ $a->receiver_name }} — {{ $a->phone }}</div>
                            <div class="text-sm text-gray-500">{{ $a->full_address }}</div>
                            <div class="flex gap-2 mt-3">
                                @unless ($a->is_default)
                                    <form method="POST" action="{{ route('shop.account.addresses.update', $a) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="receiver_name" value="{{ $a->receiver_name }}">
                                        <input type="hidden" name="phone" value="{{ $a->phone }}">
                                        <input type="hidden" name="province" value="{{ $a->province }}">
                                        <input type="hidden" name="district" value="{{ $a->district }}">
                                        <input type="hidden" name="ward" value="{{ $a->ward }}">
                                        <input type="hidden" name="address_line" value="{{ $a->address_line }}">
                                        <input type="hidden" name="label" value="{{ $a->label }}">
                                        <input type="hidden" name="is_default" value="1">
                                        <button class="text-xs text-gray-500 hover:text-pink-500">Đặt mặc định</button>
                                    </form>
                                @endunless
                                <form method="POST" action="{{ route('shop.account.addresses.destroy', $a) }}"
                                      onsubmit="return confirm('Xóa địa chỉ này?')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-red-500">Xóa</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
