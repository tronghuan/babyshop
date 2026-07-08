@extends('shop.layouts.app')
@section('title', 'Tiếp thị liên kết')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <div class="grid lg:grid-cols-4 gap-6">
        <aside class="lg:col-span-1">@include('shop.partials.account-nav')</aside>
        <div class="lg:col-span-3">
            <h1 class="text-xl font-bold mb-4">🤝 Tiếp thị liên kết (Affiliate)</h1>

            @if (! $affiliate)
                <div class="bg-white rounded-2xl border border-gray-100 p-8 text-center">
                    <div class="text-4xl">💰</div>
                    <h2 class="mt-3 text-lg font-bold">Kiếm hoa hồng khi giới thiệu bạn bè</h2>
                    <p class="mt-2 text-gray-500 max-w-md mx-auto">Nhận link giới thiệu riêng. Mỗi đơn hàng phát sinh từ link của bạn sẽ được tính hoa hồng.</p>
                    <form method="POST" action="{{ route('shop.account.affiliate.register') }}" class="mt-5">
                        @csrf
                        <button class="bg-pink-500 text-white rounded-lg px-6 py-2.5 font-medium">Tham gia ngay</button>
                    </form>
                </div>
            @else
                <div class="grid sm:grid-cols-3 gap-4 mb-4">
                    <div class="bg-white rounded-2xl border border-gray-100 p-4">
                        <div class="text-sm text-gray-500">Tổng hoa hồng</div>
                        <div class="text-2xl font-bold text-pink-500">@vnd($affiliate->total_earned)</div>
                    </div>
                    <div class="bg-white rounded-2xl border border-gray-100 p-4">
                        <div class="text-sm text-gray-500">Số dư khả dụng</div>
                        <div class="text-2xl font-bold text-green-600">@vnd($affiliate->balance)</div>
                    </div>
                    <div class="bg-white rounded-2xl border border-gray-100 p-4">
                        <div class="text-sm text-gray-500">Lượt click</div>
                        <div class="text-2xl font-bold text-sky-600">{{ number_format($affiliate->clicks) }}</div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-gray-100 p-5 mb-4" x-data="{ copied:false }">
                    <div class="text-sm font-semibold mb-2">Link giới thiệu của bạn (hoa hồng {{ rtrim(rtrim($affiliate->commission_rate,'0'),'.') }}%)</div>
                    <div class="flex gap-2">
                        <input readonly value="{{ $shareUrl }}" class="flex-1 rounded-lg border-gray-200 text-sm bg-gray-50" x-ref="url">
                        <button @click="navigator.clipboard.writeText($refs.url.value); copied=true; setTimeout(()=>copied=false,1500)"
                                class="bg-sky-500 text-white rounded-lg px-4 text-sm" x-text="copied ? '✓ Đã copy' : 'Copy'"></button>
                    </div>
                    <div class="mt-2 text-xs text-gray-400">Mã của bạn: <b>{{ $affiliate->code }}</b></div>
                </div>

                <div class="bg-white rounded-2xl border border-gray-100 p-5">
                    <h2 class="font-semibold mb-3">Lịch sử hoa hồng</h2>
                    @if ($affiliate->conversions->isEmpty())
                        <p class="text-sm text-gray-400">Chưa có đơn hàng nào từ link của bạn.</p>
                    @else
                        <table class="w-full text-sm">
                            <thead><tr class="text-left text-gray-500 border-b">
                                <th class="py-2">Đơn hàng</th><th class="py-2">Giá trị</th><th class="py-2">Hoa hồng</th><th class="py-2">Trạng thái</th>
                            </tr></thead>
                            <tbody>
                                @foreach ($affiliate->conversions as $c)
                                    <tr class="border-b border-gray-50">
                                        <td class="py-2">{{ $c->order->order_number ?? '—' }}</td>
                                        <td class="py-2">@vnd($c->order_total)</td>
                                        <td class="py-2 text-pink-500 font-medium">@vnd($c->commission)</td>
                                        <td class="py-2">
                                            <span class="text-xs px-2 py-0.5 rounded-full
                                                @class([
                                                    'bg-yellow-100 text-yellow-700' => $c->status==='pending',
                                                    'bg-green-100 text-green-700' => in_array($c->status,['approved','paid']),
                                                    'bg-red-100 text-red-700' => $c->status==='rejected',
                                                ])">
                                                {{ ['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối','paid'=>'Đã trả'][$c->status] ?? $c->status }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
