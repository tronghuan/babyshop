{{-- Dùng chung: hiển thị chi tiết 1 đơn hàng. Biến: $order --}}
@php
    $steps = ['pending','confirmed','preparing','shipping','delivered'];
    $currentIndex = array_search($order->status, $steps);
@endphp

<div class="bg-white rounded-2xl border border-gray-100 p-5">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <div class="text-sm text-gray-500">Mã đơn hàng</div>
            <div class="font-bold text-lg">{{ $order->order_number }}</div>
        </div>
        <span class="px-3 py-1 rounded-full text-sm font-medium
            @class([
                'bg-yellow-100 text-yellow-700' => $order->status==='pending',
                'bg-blue-100 text-blue-700' => in_array($order->status,['confirmed','preparing']),
                'bg-indigo-100 text-indigo-700' => $order->status==='shipping',
                'bg-green-100 text-green-700' => $order->status==='delivered',
                'bg-red-100 text-red-700' => $order->status==='cancelled',
            ])">
            {{ $order->status_label }}
        </span>
    </div>

    {{-- Timeline --}}
    @if ($order->status !== 'cancelled')
        <div class="flex items-center mb-6">
            @foreach ($steps as $i => $step)
                <div class="flex flex-col items-center text-center flex-1">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm
                        {{ $i <= $currentIndex ? 'bg-pink-500 text-white' : 'bg-gray-200 text-gray-400' }}">
                        {{ $i + 1 }}
                    </div>
                    <span class="text-xs mt-1 {{ $i <= $currentIndex ? 'text-gray-700' : 'text-gray-400' }}">
                        {{ \App\Models\Order::STATUSES[$step] }}
                    </span>
                </div>
                @if (!$loop->last)
                    <div class="h-0.5 flex-1 {{ $i < $currentIndex ? 'bg-pink-500' : 'bg-gray-200' }} -mt-4"></div>
                @endif
            @endforeach
        </div>
    @endif

    <div class="grid sm:grid-cols-2 gap-4 text-sm mb-4">
        <div>
            <div class="text-gray-500 mb-1">Người nhận</div>
            <div>{{ $order->customer_name }} — {{ $order->customer_phone }}</div>
            <div class="text-gray-600">{{ $order->full_address }}</div>
        </div>
        <div>
            <div class="text-gray-500 mb-1">Thanh toán</div>
            <div>{{ \App\Models\Order::PAYMENT_METHODS[$order->payment_method] ?? $order->payment_method }}</div>
            <div class="text-gray-600">Ngày đặt: {{ $order->created_at->format('d/m/Y H:i') }}</div>
        </div>
    </div>

    <div class="divide-y border-t">
        @foreach ($order->items as $item)
            <div class="flex justify-between py-3 text-sm">
                <div>
                    <div>{{ $item->product_name }}</div>
                    @if ($item->variant_name)<div class="text-gray-400 text-xs">{{ $item->variant_name }}</div>@endif
                    <div class="text-gray-400 text-xs">@vnd($item->price) × {{ $item->quantity }}</div>
                </div>
                <div class="font-medium">@vnd($item->subtotal)</div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 space-y-1 text-sm">
        <div class="flex justify-between"><span class="text-gray-500">Tạm tính</span><span>@vnd($order->subtotal)</span></div>
        <div class="flex justify-between"><span class="text-gray-500">Phí vận chuyển</span><span>@vnd($order->shipping_fee)</span></div>
        @if ($order->discount > 0)
            <div class="flex justify-between text-green-600"><span>Giảm giá</span><span>- @vnd($order->discount)</span></div>
        @endif
        <div class="flex justify-between font-bold text-base pt-1"><span>Tổng cộng</span><span class="text-pink-500">@vnd($order->total)</span></div>
    </div>
</div>
