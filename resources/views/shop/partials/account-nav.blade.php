<div class="bg-white rounded-2xl border border-gray-100 p-3 text-sm">
    <div class="px-3 py-2 font-semibold text-gray-700">👤 {{ Auth::user()->name }}</div>
    <a href="{{ route('shop.account.orders') }}" class="block px-3 py-2 rounded-lg hover:bg-pink-50 {{ request()->routeIs('shop.account.orders','shop.account.order') ? 'bg-pink-50 text-pink-600' : '' }}">Đơn hàng của tôi</a>
    <a href="{{ route('shop.account.loyalty') }}" class="block px-3 py-2 rounded-lg hover:bg-pink-50 {{ request()->routeIs('shop.account.loyalty') ? 'bg-pink-50 text-pink-600' : '' }}">Điểm thưởng &amp; Hạng</a>
    <a href="{{ route('shop.account.wishlist') }}" class="block px-3 py-2 rounded-lg hover:bg-pink-50 {{ request()->routeIs('shop.account.wishlist') ? 'bg-pink-50 text-pink-600' : '' }}">Yêu thích &amp; Quà tặng</a>
    <a href="{{ route('shop.account.babies') }}" class="block px-3 py-2 rounded-lg hover:bg-pink-50 {{ request()->routeIs('shop.account.babies*') ? 'bg-pink-50 text-pink-600' : '' }}">Bé của tôi</a>
    <a href="{{ route('shop.account.subscriptions') }}" class="block px-3 py-2 rounded-lg hover:bg-pink-50 {{ request()->routeIs('shop.account.subscriptions*') ? 'bg-pink-50 text-pink-600' : '' }}">Giao hàng định kỳ</a>
    <a href="{{ route('shop.account.affiliate') }}" class="block px-3 py-2 rounded-lg hover:bg-pink-50 {{ request()->routeIs('shop.account.affiliate*') ? 'bg-pink-50 text-pink-600' : '' }}">Tiếp thị liên kết</a>
    <a href="{{ route('shop.account.addresses') }}" class="block px-3 py-2 rounded-lg hover:bg-pink-50 {{ request()->routeIs('shop.account.addresses') ? 'bg-pink-50 text-pink-600' : '' }}">Sổ địa chỉ</a>
    <a href="{{ route('profile.edit') }}" class="block px-3 py-2 rounded-lg hover:bg-pink-50">Thông tin tài khoản</a>
    <form method="POST" action="{{ route('logout') }}">@csrf
        <button class="block w-full text-left px-3 py-2 rounded-lg hover:bg-pink-50 text-red-500">Đăng xuất</button>
    </form>
</div>
