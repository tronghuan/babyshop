@extends('shop.layouts.app')
@section('title', 'Điểm thưởng & Hạng thành viên')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <div class="grid lg:grid-cols-4 gap-6">
        <aside class="lg:col-span-1">@include('shop.partials.account-nav')</aside>
        <div class="lg:col-span-3 space-y-6">

            {{-- Thẻ điểm + hạng --}}
            <div class="rounded-2xl p-6 text-white" style="background: linear-gradient(135deg, {{ $currentTier->color ?? '#ec4899' }}, #0ea5e9)">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="text-sm opacity-90">Số điểm hiện có</div>
                        <div class="text-4xl font-extrabold">{{ number_format($user->points_balance) }} <span class="text-lg font-normal">điểm</span></div>
                        <div class="text-sm opacity-90 mt-1">≈ @vnd($user->points_balance * $pointValue) khi thanh toán</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm opacity-90">Hạng thành viên</div>
                        <div class="text-2xl font-bold">{{ $currentTier->name ?? 'Thành viên mới' }}</div>
                        <div class="text-sm opacity-90 mt-1">Tích lũy: {{ number_format($user->lifetime_points) }} điểm</div>
                    </div>
                </div>

                @if ($nextTier)
                    @php
                        $prev = $currentTier->min_points ?? 0;
                        $span = max(1, $nextTier->min_points - $prev);
                        $pct = min(100, max(0, round(($user->lifetime_points - $prev) / $span * 100)));
                        $need = max(0, $nextTier->min_points - $user->lifetime_points);
                    @endphp
                    <div class="mt-5">
                        <div class="flex justify-between text-xs opacity-90 mb-1">
                            <span>{{ $currentTier->name ?? 'Mới' }}</span>
                            <span>Còn {{ number_format($need) }} điểm lên {{ $nextTier->name }}</span>
                        </div>
                        <div class="h-2.5 bg-white/30 rounded-full overflow-hidden">
                            <div class="h-full bg-white" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @else
                    <div class="mt-4 text-sm opacity-90">🎉 Bạn đang ở hạng cao nhất!</div>
                @endif
            </div>

            {{-- Các hạng & quyền lợi --}}
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <h2 class="font-bold mb-4">Hạng thành viên & quyền lợi</h2>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach ($tiers as $tier)
                        <div class="rounded-xl border p-4 {{ $currentTier && $currentTier->id === $tier->id ? 'border-pink-400 bg-pink-50' : 'border-gray-100' }}">
                            <div class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full" style="background: {{ $tier->color }}"></span>
                                <span class="font-semibold">{{ $tier->name }}</span>
                            </div>
                            <div class="text-xs text-gray-500 mt-1">Từ {{ number_format($tier->min_points) }} điểm</div>
                            <div class="text-xs text-gray-600 mt-2">
                                Nhân điểm x{{ rtrim(rtrim($tier->earn_multiplier,'0'),'.') }}
                                @if ($tier->discount_percent > 0)· Giảm {{ rtrim(rtrim($tier->discount_percent,'0'),'.') }}%@endif
                            </div>
                            @if ($tier->benefits)<div class="text-xs text-gray-400 mt-1">{{ $tier->benefits }}</div>@endif
                        </div>
                    @endforeach
                </div>
                <p class="text-xs text-gray-400 mt-3">Cứ chi tiêu {{ number_format(\App\Services\LoyaltyService::EARN_DIVISOR) }}đ được 1 điểm (nhân theo hệ số hạng). 1 điểm = @vnd($pointValue).</p>
            </div>

            {{-- Lịch sử điểm --}}
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <h2 class="font-bold mb-3">Lịch sử điểm</h2>
                @if ($transactions->isEmpty())
                    <p class="text-sm text-gray-400">Chưa có giao dịch điểm nào. Hãy mua sắm để tích điểm nhé!</p>
                @else
                    <table class="w-full text-sm">
                        <thead><tr class="text-left text-gray-500 border-b">
                            <th class="py-2">Thời gian</th><th class="py-2">Nội dung</th><th class="py-2 text-right">Điểm</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($transactions as $t)
                                <tr class="border-b border-gray-50">
                                    <td class="py-2 text-gray-400">{{ $t->created_at->format('d/m/Y') }}</td>
                                    <td class="py-2">{{ $t->description ?? $t->type_label }}</td>
                                    <td class="py-2 text-right font-semibold {{ $t->points >= 0 ? 'text-green-600' : 'text-red-500' }}">
                                        {{ $t->points >= 0 ? '+' : '' }}{{ number_format($t->points) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
