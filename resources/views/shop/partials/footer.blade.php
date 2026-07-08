<footer class="bg-white border-t border-gray-100 mt-12">
    <div class="max-w-7xl mx-auto px-4 py-10 grid grid-cols-2 md:grid-cols-4 gap-8 text-sm">
        <div class="col-span-2 md:col-span-1">
            <div class="flex items-center gap-2 mb-3">
                <span class="text-2xl">🍼</span>
                <span class="text-lg font-bold text-pink-500">Baby<span class="text-sky-500">shop</span></span>
            </div>
            <p class="text-gray-500">Đồ dùng, thời trang & dinh dưỡng chính hãng cho mẹ và bé yêu.</p>

            <h4 class="font-semibold mt-4 mb-2">Đăng ký nhận bản tin</h4>
            <form method="POST" action="{{ route('shop.newsletter.subscribe') }}" class="flex gap-2">
                @csrf
                <input name="email" type="email" required placeholder="Email của bạn"
                       class="flex-1 rounded-lg border-gray-200 text-sm">
                <button class="bg-pink-500 text-white rounded-lg px-3 text-sm hover:bg-pink-600">Đăng ký</button>
            </form>
            @if (session('success'))
                <p class="text-green-600 text-xs mt-1">{{ session('success') }}</p>
            @endif
        </div>
        <div>
            <h4 class="font-semibold mb-3">Mua sắm</h4>
            <ul class="space-y-2 text-gray-500">
                <li><a href="{{ route('shop.catalog') }}" class="hover:text-pink-500">Tất cả sản phẩm</a></li>
                <li><a href="{{ route('shop.track') }}" class="hover:text-pink-500">Tra cứu đơn hàng</a></li>
            </ul>
        </div>
        <div>
            <h4 class="font-semibold mb-3">Hỗ trợ</h4>
            <ul class="space-y-2 text-gray-500">
                <li>Hotline: 1900 0000</li>
                <li>Email: hotro@babyshop.vn</li>
            </ul>
        </div>
        <div>
            <h4 class="font-semibold mb-3">Chính sách</h4>
            <ul class="space-y-2 text-gray-500">
                <li>Đổi trả 7 ngày</li>
                <li>Giao hàng toàn quốc</li>
                <li>Miễn phí ship đơn từ 500k</li>
            </ul>
        </div>
    </div>
    <div class="border-t border-gray-100 py-4 text-center text-xs text-gray-400">
        © {{ date('Y') }} Babyshop. Demo thương mại điện tử Mẹ & Bé.
    </div>
</footer>
