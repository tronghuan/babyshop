<header x-data="{ mobileNav: false }" class="bg-white shadow-sm sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center gap-4 h-16">
            {{-- Logo --}}
            <a href="{{ route('shop.home') }}" class="flex items-center gap-2 shrink-0">
                <span class="text-2xl">🍼</span>
                <span class="text-xl font-bold text-pink-500">Baby<span class="text-sky-500">shop</span></span>
            </a>

            {{-- Search with autocomplete --}}
            <div class="flex-1 max-w-xl relative"
                 x-data="searchBox()">
                <form action="{{ route('shop.catalog') }}" method="GET" @submit="open=false">
                    <div class="relative">
                        <input type="text" name="q" x-model="q" @input.debounce.250ms="search()"
                               @focus="open = results.length > 0" @click.away="open=false"
                               autocomplete="off"
                               placeholder="Tìm tã, sữa, quần áo, đồ chơi…"
                               class="w-full rounded-full border-gray-200 bg-gray-50 pl-4 pr-10 py-2 text-sm focus:border-pink-300 focus:ring-pink-200">
                        <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400">
                            🔍
                        </button>
                    </div>
                </form>
                {{-- Suggestions --}}
                <div x-show="open" x-cloak
                     class="absolute mt-1 w-full bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden z-50">
                    <template x-if="loading">
                        <div class="px-4 py-3 text-sm text-gray-400">Đang tìm…</div>
                    </template>
                    <template x-for="p in results" :key="p.url">
                        <a :href="p.url" class="flex items-center gap-3 px-4 py-2 hover:bg-pink-50">
                            <img :src="p.image || 'https://placehold.co/40x40?text=%F0%9F%8D%BC'" class="w-10 h-10 rounded object-cover bg-gray-100" alt="">
                            <div class="min-w-0">
                                <div class="text-sm text-gray-800 truncate" x-text="p.name"></div>
                                <div class="text-xs text-pink-500 font-semibold" x-text="p.price_formatted"></div>
                            </div>
                        </a>
                    </template>
                    <template x-if="!loading && results.length === 0 && q.length >= 2">
                        <div class="px-4 py-3 text-sm text-gray-400">Không có gợi ý.</div>
                    </template>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-3 shrink-0">
                @auth
                    <div class="relative" x-data="{ open:false }">
                        <button @click="open=!open" class="text-sm text-gray-600 hover:text-pink-500 flex items-center gap-1">
                            👤 <span class="hidden sm:inline">{{ Str::limit(Auth::user()->name, 12) }}</span>
                        </button>
                        <div x-show="open" x-cloak @click.away="open=false"
                             class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-100 py-1 text-sm">
                            <a href="{{ route('shop.account.orders') }}" class="block px-4 py-2 hover:bg-pink-50">Đơn hàng của tôi</a>
                            <a href="{{ route('shop.account.wishlist') }}" class="block px-4 py-2 hover:bg-pink-50">Yêu thích &amp; Quà tặng</a>
                            <a href="{{ route('shop.account.babies') }}" class="block px-4 py-2 hover:bg-pink-50">Bé của tôi</a>
                            <a href="{{ route('shop.account.addresses') }}" class="block px-4 py-2 hover:bg-pink-50">Sổ địa chỉ</a>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 hover:bg-pink-50">Tài khoản</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button class="block w-full text-left px-4 py-2 hover:bg-pink-50 text-red-500">Đăng xuất</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="text-sm text-gray-600 hover:text-pink-500">Đăng nhập</a>
                @endauth

                {{-- Mini-cart --}}
                <div class="relative" x-data="miniCart({{ $cartCount ?? 0 }})" @cart-updated.window="refresh()">
                    <button @click="toggle()" class="relative text-gray-600 hover:text-pink-500">
                        🛒
                        <span x-show="count > 0" x-text="count"
                              class="absolute -top-2 -right-2 bg-pink-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center"></span>
                    </button>
                    <div x-show="open" x-cloak @click.away="open=false"
                         class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-xl border border-gray-100 z-50">
                        <div class="p-3 border-b font-semibold text-sm">Giỏ hàng (<span x-text="count"></span>)</div>
                        <div class="max-h-72 overflow-auto">
                            <template x-if="items.length === 0">
                                <div class="px-4 py-6 text-center text-sm text-gray-400">Giỏ hàng trống</div>
                            </template>
                            <template x-for="it in items" :key="it.id">
                                <a :href="it.url" class="flex gap-3 px-3 py-2 hover:bg-pink-50">
                                    <img :src="it.image || 'https://placehold.co/48x48?text=%F0%9F%8D%BC'" class="w-12 h-12 rounded object-cover bg-gray-100" alt="">
                                    <div class="flex-1 min-w-0">
                                        <div class="text-sm truncate" x-text="it.name"></div>
                                        <div class="text-xs text-gray-400" x-text="(it.variant ? it.variant + ' · ' : '') + 'SL ' + it.quantity"></div>
                                        <div class="text-xs text-pink-500 font-semibold" x-text="it.price_formatted"></div>
                                    </div>
                                </a>
                            </template>
                        </div>
                        <div class="p-3 border-t">
                            <div class="flex justify-between text-sm mb-2">
                                <span>Tạm tính</span><span class="font-semibold text-pink-500" x-text="subtotal"></span>
                            </div>
                            <a href="{{ route('shop.cart') }}" class="block text-center bg-gray-100 rounded-lg py-2 text-sm mb-1">Xem giỏ hàng</a>
                            <a href="{{ route('shop.checkout') }}" class="block text-center bg-pink-500 text-white rounded-lg py-2 text-sm">Thanh toán</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Category nav --}}
        <nav class="hidden md:flex items-center gap-1 h-11 text-sm border-t border-gray-100">
            <a href="{{ route('shop.catalog') }}" class="px-3 py-2 rounded hover:bg-pink-50 font-medium">Tất cả</a>
            <a href="{{ route('shop.flash-sale') }}" class="px-3 py-2 rounded hover:bg-pink-50 text-red-500 font-medium {{ request()->routeIs('shop.flash-sale') ? 'bg-pink-50' : '' }}">⚡ Flash Sale</a>
            <a href="{{ route('shop.combo') }}" class="px-3 py-2 rounded hover:bg-pink-50 {{ request()->routeIs('shop.combo*') ? 'text-pink-600 font-medium' : '' }}">Combo</a>
            @foreach (($navCategories ?? []) as $cat)
                <div class="relative" x-data="{ open:false }" @mouseenter="open=true" @mouseleave="open=false">
                    <a href="{{ route('shop.category', $cat->slug) }}" class="px-3 py-2 rounded hover:bg-pink-50 inline-flex items-center gap-1">
                        {{ $cat->name }}
                        @if ($cat->children->isNotEmpty())<span class="text-xs text-gray-400">▾</span>@endif
                    </a>
                    @if ($cat->children->isNotEmpty())
                        <div x-show="open" x-cloak class="absolute left-0 top-full bg-white rounded-lg shadow-lg border border-gray-100 py-1 w-52 z-50">
                            @foreach ($cat->children as $child)
                                <a href="{{ route('shop.category', $child->slug) }}" class="block px-4 py-2 hover:bg-pink-50">{{ $child->name }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
            <a href="{{ route('shop.blog') }}" class="px-3 py-2 rounded hover:bg-pink-50 {{ request()->routeIs('shop.blog*') ? 'text-pink-600 font-medium' : '' }}">Blog</a>
            <a href="{{ route('shop.size-guide') }}" class="px-3 py-2 rounded hover:bg-pink-50 {{ request()->routeIs('shop.size-guide') ? 'text-pink-600 font-medium' : '' }}">Hướng dẫn size</a>
            <a href="{{ route('shop.track') }}" class="px-3 py-2 rounded hover:bg-pink-50 ml-auto text-gray-500">Tra cứu đơn</a>
        </nav>
    </div>
</header>
