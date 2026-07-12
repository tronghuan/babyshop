@extends('shop.layouts.app')
@section('title', 'Thanh toán')

@php
    $default = auth()->check() ? auth()->user()->defaultAddress() : null;
@endphp

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6"
     x-data="{
        province: '{{ $default->province ?? '' }}',
        methodId: '{{ $shippingMethods->first()->id ?? '' }}',
        shipping: {{ (float) $pricing['shipping_fee'] }}, shippingText: '{{ $pricing['free_shipping'] ? 'Miễn phí' : number_format($pricing['shipping_fee'],0,',','.').' ₫' }}',
        subtotal: {{ (float) $pricing['subtotal'] }},
        discount: {{ (float) $pricing['discount'] }},
        giftCard: {{ (float) $pricing['gift_card_amount'] }},
        loyalty: {{ (float) $pricing['loyalty_discount'] }},
        total: {{ (float) $pricing['total'] }},
        fmt(n){ return new Intl.NumberFormat('vi-VN').format(n) + ' ₫' },
        async estimate() {
            if (!this.province) return;
            const res = await fetch('{{ route('shop.checkout.ship') }}', {
                method:'POST',
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'},
                body: JSON.stringify({ province: this.province, shipping_method_id: this.methodId })
            });
            const d = await res.json();
            this.shipping = d.shipping_fee; this.shippingText = d.shipping_fee_formatted;
            this.discount = d.discount; this.giftCard = d.gift_card_amount; this.loyalty = d.loyalty_discount; this.total = d.total;
        }
     }" x-init="estimate()">
    <h1 class="text-2xl font-bold mb-6">Thanh toán</h1>

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- Cột trái: form đặt hàng --}}
        <form id="checkout-form" method="POST" action="{{ route('shop.checkout.store') }}" class="lg:col-span-2 space-y-6">
            @csrf
            {{-- Thông tin giao hàng --}}
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <h2 class="font-bold mb-4">Thông tin giao hàng</h2>

                @if ($addresses->isNotEmpty())
                    <div class="mb-4 text-sm">
                        <label class="text-gray-500">Chọn địa chỉ đã lưu:</label>
                        <select onchange="if(this.value){document.dispatchEvent(new CustomEvent('fill-address',{detail:JSON.parse(this.value)}))}"
                                class="w-full mt-1 rounded-lg border-gray-200">
                            <option value="">-- Nhập địa chỉ mới --</option>
                            @foreach ($addresses as $a)
                                @php($addrData = ['receiver_name'=>$a->receiver_name,'phone'=>$a->phone,'province'=>$a->province,'district'=>$a->district,'ward'=>$a->ward,'address_line'=>$a->address_line])
                                <option value='{{ json_encode($addrData, JSON_UNESCAPED_UNICODE) }}'>
                                    {{ $a->label ?? 'Địa chỉ' }} — {{ $a->receiver_name }}, {{ $a->full_address }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="grid sm:grid-cols-2 gap-4"
                     x-data @fill-address.document="
                        $refs.name.value=$event.detail.receiver_name;
                        $refs.phone.value=$event.detail.phone;
                        $refs.ward.value=$event.detail.ward;
                        $refs.district.value=$event.detail.district;
                        $refs.prov.value=$event.detail.province; province=$event.detail.province;
                        $refs.line.value=$event.detail.address_line; estimate();">
                    <div>
                        <label class="text-sm text-gray-600">Họ tên người nhận *</label>
                        <input x-ref="name" name="customer_name" required value="{{ old('customer_name', $default->receiver_name ?? (auth()->user()->name ?? '')) }}"
                               class="w-full mt-1 rounded-lg border-gray-200">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Số điện thoại *</label>
                        <input x-ref="phone" name="customer_phone" required value="{{ old('customer_phone', $default->phone ?? (auth()->user()->phone ?? '')) }}"
                               class="w-full mt-1 rounded-lg border-gray-200">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-sm text-gray-600">Email (nhận thông báo đơn)</label>
                        <input name="customer_email" type="email" value="{{ old('customer_email', auth()->user()->email ?? '') }}"
                               class="w-full mt-1 rounded-lg border-gray-200">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Tỉnh / Thành phố *</label>
                        <input x-ref="prov" name="province" required x-model="province" @change="estimate()"
                               value="{{ old('province') }}" class="w-full mt-1 rounded-lg border-gray-200">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Quận / Huyện *</label>
                        <input x-ref="district" name="district" required value="{{ old('district') }}" class="w-full mt-1 rounded-lg border-gray-200">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Phường / Xã *</label>
                        <input x-ref="ward" name="ward" required value="{{ old('ward') }}" class="w-full mt-1 rounded-lg border-gray-200">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Địa chỉ cụ thể *</label>
                        <input x-ref="line" name="address_line" required value="{{ old('address_line') }}" placeholder="Số nhà, tên đường"
                               class="w-full mt-1 rounded-lg border-gray-200">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-sm text-gray-600">Ghi chú</label>
                        <textarea name="note" rows="2" class="w-full mt-1 rounded-lg border-gray-200">{{ old('note') }}</textarea>
                    </div>
                </div>
                @error('customer_name')<p class="text-red-500 text-sm mt-2">{{ $message }}</p>@enderror
            </div>

            {{-- Vận chuyển --}}
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <h2 class="font-bold mb-4">Phương thức vận chuyển</h2>
                <div class="space-y-2">
                    @forelse ($shippingMethods as $m)
                        <label class="flex items-center justify-between border rounded-lg p-3 cursor-pointer"
                               :class="methodId==='{{ $m->id }}' ? 'border-pink-400 bg-pink-50' : 'border-gray-200'">
                            <span class="flex items-center gap-2 text-sm">
                                <input type="radio" name="shipping_method_id" value="{{ $m->id }}"
                                       x-model="methodId" @change="estimate()" class="text-pink-500">
                                {{ $m->name }} <span class="text-gray-400">{{ $m->description }}</span>
                            </span>
                            <span class="text-sm text-gray-600">@vnd($m->base_fee)</span>
                        </label>
                    @empty
                        <p class="text-sm text-gray-400">Phí ship mặc định sẽ được tính tự động.</p>
                    @endforelse
                </div>
            </div>

            {{-- Thanh toán --}}
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <h2 class="font-bold mb-4">Phương thức thanh toán</h2>
                <div class="space-y-2">
                    @foreach ($paymentMethods as $key => $label)
                        <label class="flex items-center gap-2 border rounded-lg p-3 cursor-pointer border-gray-200 has-[:checked]:border-pink-400 has-[:checked]:bg-pink-50">
                            <input type="radio" name="payment_method" value="{{ $key }}" class="text-pink-500" @checked($loop->first)>
                            <span class="text-sm">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </form>

        {{-- Cột phải: tóm tắt + khuyến mãi --}}
        <div class="lg:col-span-1 space-y-4">
            {{-- Mã giảm giá --}}
            <div class="bg-white rounded-2xl border border-gray-100 p-4">
                <div class="text-sm font-semibold mb-2">🎟️ Mã giảm giá</div>
                @if ($pricing['coupon'])
                    <div class="flex items-center justify-between bg-green-50 rounded-lg px-3 py-2 text-sm">
                        <span class="text-green-700 font-medium">{{ $pricing['coupon']->code }} — {{ $pricing['coupon']->name }}</span>
                        <form method="POST" action="{{ route('shop.checkout.coupon.remove') }}">@csrf @method('DELETE')
                            <button class="text-red-400 hover:text-red-600 text-xs">Gỡ</button>
                        </form>
                    </div>
                @else
                    <form method="POST" action="{{ route('shop.checkout.coupon') }}" class="flex gap-2">
                        @csrf
                        <input name="coupon_code" placeholder="Nhập mã" class="flex-1 rounded-lg border-gray-200 text-sm">
                        <button class="bg-gray-800 text-white rounded-lg px-4 text-sm">Áp dụng</button>
                    </form>
                @endif
            </div>

            {{-- Thẻ quà tặng --}}
            <div class="bg-white rounded-2xl border border-gray-100 p-4">
                <div class="text-sm font-semibold mb-2">💳 Thẻ quà tặng</div>
                @if ($pricing['gift_card'])
                    <div class="flex items-center justify-between bg-sky-50 rounded-lg px-3 py-2 text-sm">
                        <span class="text-sky-700 font-medium">{{ $pricing['gift_card']->code }} (còn {{ number_format((float) $pricing['gift_card']->balance, 0, ',', '.') }} ₫)</span>
                        <form method="POST" action="{{ route('shop.checkout.giftcard.remove') }}">@csrf @method('DELETE')
                            <button class="text-red-400 hover:text-red-600 text-xs">Gỡ</button>
                        </form>
                    </div>
                @else
                    <form method="POST" action="{{ route('shop.checkout.giftcard') }}" class="flex gap-2">
                        @csrf
                        <input name="gift_card_code" placeholder="Nhập mã thẻ" class="flex-1 rounded-lg border-gray-200 text-sm">
                        <button class="bg-gray-800 text-white rounded-lg px-4 text-sm">Áp dụng</button>
                    </form>
                @endif
            </div>

            {{-- Điểm thưởng --}}
            @auth
                @if (($pointsBalance ?? 0) > 0 || $pricing['points_redeemed'] > 0)
                    <div class="bg-white rounded-2xl border border-gray-100 p-4">
                        <div class="text-sm font-semibold mb-2">⭐ Điểm thưởng (bạn có {{ number_format($pointsBalance) }} điểm)</div>
                        @if ($pricing['points_redeemed'] > 0)
                            <div class="flex items-center justify-between bg-amber-50 rounded-lg px-3 py-2 text-sm">
                                <span class="text-amber-700 font-medium">Dùng {{ number_format($pricing['points_redeemed']) }} điểm (−{{ number_format((float) $pricing['loyalty_discount'], 0, ',', '.') }} ₫)</span>
                                <form method="POST" action="{{ route('shop.checkout.points.remove') }}">@csrf @method('DELETE')
                                    <button class="text-red-400 hover:text-red-600 text-xs">Gỡ</button>
                                </form>
                            </div>
                        @else
                            <form method="POST" action="{{ route('shop.checkout.points') }}" class="flex gap-2">
                                @csrf
                                <input name="points" type="number" min="1" max="{{ $pricing['redeemable_points'] }}" placeholder="Số điểm (tối đa {{ number_format($pricing['redeemable_points']) }})" class="flex-1 rounded-lg border-gray-200 text-sm">
                                <button class="bg-gray-800 text-white rounded-lg px-4 text-sm">Dùng</button>
                            </form>
                            <div class="mt-1 text-xs text-gray-400">1 điểm = @vnd(\App\Services\LoyaltyService::POINT_VALUE)</div>
                        @endif
                    </div>
                @endif
            @endauth

            {{-- Tóm tắt --}}
            <div class="bg-white rounded-2xl border border-gray-100 p-5 sticky top-24">
                <h2 class="font-bold mb-4">Đơn hàng ({{ $cart->item_count }})</h2>
                <div class="space-y-3 max-h-56 overflow-auto mb-4">
                    @foreach ($cart->items as $item)
                        <div class="flex gap-3 text-sm">
                            <img src="{{ $item->product?->cover_image_url ?? 'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?w=48&h=48&fit=crop&auto=format' }}"
                                 class="w-12 h-12 rounded object-cover bg-gray-50" alt="">
                            <div class="flex-1 min-w-0">
                                <div class="truncate">{{ $item->product?->name }}</div>
                                <div class="text-gray-400 text-xs">{{ $item->variant?->name }} × {{ $item->quantity }}</div>
                            </div>
                            <div>@vnd($item->line_total)</div>
                        </div>
                    @endforeach
                </div>
                <div class="flex justify-between text-sm mb-1"><span class="text-gray-500">Tạm tính</span><span>@vnd($cart->subtotal)</span></div>
                <div class="flex justify-between text-sm mb-1" x-show="discount > 0">
                    <span class="text-gray-500">Giảm giá</span><span class="text-green-600" x-text="'−' + fmt(discount)"></span>
                </div>
                <div class="flex justify-between text-sm mb-1"><span class="text-gray-500">Phí vận chuyển</span><span x-text="shippingText"></span></div>
                <div class="flex justify-between text-sm mb-1" x-show="loyalty > 0">
                    <span class="text-gray-500">Điểm thưởng</span><span class="text-amber-600" x-text="'−' + fmt(loyalty)"></span>
                </div>
                <div class="flex justify-between text-sm mb-1" x-show="giftCard > 0">
                    <span class="text-gray-500">Thẻ quà tặng</span><span class="text-sky-600" x-text="'−' + fmt(giftCard)"></span>
                </div>
                <div class="border-t my-3"></div>
                <div class="flex justify-between font-bold text-lg mb-4"><span>Tổng cộng</span><span class="text-pink-500" x-text="fmt(total)"></span></div>
                <button type="submit" form="checkout-form" class="w-full bg-pink-500 text-white rounded-lg py-3 font-medium hover:bg-pink-600">Đặt hàng</button>
                <p class="text-xs text-gray-400 mt-2 text-center">Bằng việc đặt hàng, bạn đồng ý với điều khoản của Babyshop.</p>
            </div>
        </div>
    </div>
</div>
@endsection
