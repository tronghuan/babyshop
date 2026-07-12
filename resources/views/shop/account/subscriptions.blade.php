@extends('shop.layouts.app')
@section('title', 'Giao hàng định kỳ')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <div class="grid lg:grid-cols-4 gap-6">
        <aside class="lg:col-span-1">@include('shop.partials.account-nav')</aside>
        <div class="lg:col-span-3">
            <h1 class="text-xl font-bold mb-1">🔁 Giao hàng định kỳ</h1>
            <p class="text-sm text-gray-500 mb-4">Đăng ký nhận sản phẩm hay dùng (bỉm, sữa...) tự động theo chu kỳ, khỏi lo hết hàng.</p>

            @if ($subscriptions->isEmpty())
                <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">
                    Bạn chưa có đăng ký định kỳ nào. Vào trang sản phẩm và chọn "Đăng ký định kỳ" để bắt đầu.
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($subscriptions as $sub)
                        <div class="bg-white rounded-2xl border border-gray-100 p-4 flex flex-wrap items-center gap-4">
                            <img src="{{ $sub->product?->cover_image_url ?? 'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?w=64&h=64&fit=crop&auto=format' }}" class="w-16 h-16 rounded-lg object-cover bg-gray-50" alt="">
                            <div class="flex-1 min-w-0">
                                <a href="{{ $sub->product ? route('shop.product', $sub->product->slug) : '#' }}" class="font-medium text-gray-800 hover:text-pink-500">{{ $sub->product?->name }}</a>
                                <div class="text-sm text-gray-500">
                                    {{ $sub->variant?->name }} × {{ $sub->quantity }} · {{ $sub->interval_label }} · @vnd($sub->price)
                                </div>
                                <div class="text-xs text-gray-400 mt-0.5">
                                    Lần giao kế tiếp: {{ optional($sub->next_delivery_at)->format('d/m/Y') ?? '—' }}
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs px-2 py-1 rounded-full
                                    @class([
                                        'bg-green-100 text-green-700' => $sub->status==='active',
                                        'bg-yellow-100 text-yellow-700' => $sub->status==='paused',
                                        'bg-gray-100 text-gray-500' => $sub->status==='cancelled',
                                    ])">
                                    {{ ['active'=>'Đang chạy','paused'=>'Tạm dừng','cancelled'=>'Đã hủy'][$sub->status] ?? $sub->status }}
                                </span>
                                @if ($sub->status === 'active')
                                    <form method="POST" action="{{ route('shop.account.subscriptions.update', $sub) }}">@csrf @method('PATCH')
                                        <input type="hidden" name="action" value="pause">
                                        <button class="text-xs bg-gray-100 rounded-lg px-3 py-1.5">Tạm dừng</button>
                                    </form>
                                @elseif ($sub->status === 'paused')
                                    <form method="POST" action="{{ route('shop.account.subscriptions.update', $sub) }}">@csrf @method('PATCH')
                                        <input type="hidden" name="action" value="resume">
                                        <button class="text-xs bg-green-500 text-white rounded-lg px-3 py-1.5">Tiếp tục</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('shop.account.subscriptions.destroy', $sub) }}" onsubmit="return confirm('Xóa đăng ký này?')">@csrf @method('DELETE')
                                    <button class="text-xs text-red-400 hover:text-red-600 px-2">Xóa</button>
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
