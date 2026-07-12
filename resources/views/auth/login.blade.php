<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    {{-- Quick-fill buttons for dev/demo --}}
    <div class="mb-5 p-3 bg-amber-50 border border-amber-200 rounded-xl">
        <p class="text-xs text-amber-700 font-semibold mb-2">⚡ Đăng nhập nhanh (demo)</p>
        <div class="flex gap-2">
            <button type="button"
                onclick="document.getElementById('email').value='admin@babyshop.vn'; document.getElementById('password').value='password';"
                class="flex-1 text-xs bg-red-500 hover:bg-red-600 text-white rounded-lg py-1.5 px-2 transition">
                🔑 Admin
            </button>
            <button type="button"
                onclick="document.getElementById('email').value='khach@babyshop.vn'; document.getElementById('password').value='password';"
                class="flex-1 text-xs bg-sky-500 hover:bg-sky-600 text-white rounded-lg py-1.5 px-2 transition">
                👤 Khách hàng
            </button>
        </div>
        <p class="text-[10px] text-amber-600 mt-1.5">Password: <code class="font-mono bg-amber-100 px-1 rounded">password</code></p>
    </div>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="ms-3">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>

    {{-- Đăng nhập khác --}}
    <div class="mt-6">
        <div class="relative text-center">
            <span class="bg-white px-2 text-xs text-gray-400 relative z-10">hoặc</span>
            <div class="absolute inset-0 top-1/2 border-t border-gray-200"></div>
        </div>
        <div class="mt-4 space-y-2">
            <a href="{{ route('phone.login') }}"
               class="flex items-center justify-center gap-2 w-full border border-gray-200 rounded-lg py-2 text-sm hover:bg-gray-50">
                📱 Đăng nhập bằng số điện thoại (OTP)
            </a>
            <a href="{{ route('social.redirect', 'google') }}"
               class="flex items-center justify-center gap-2 w-full border border-gray-200 rounded-lg py-2 text-sm hover:bg-gray-50">
                <span class="text-red-500 font-bold">G</span> Đăng nhập với Google
            </a>
            <a href="{{ route('social.redirect', 'facebook') }}"
               class="flex items-center justify-center gap-2 w-full border border-gray-200 rounded-lg py-2 text-sm hover:bg-gray-50">
                <span class="text-blue-600 font-bold">f</span> Đăng nhập với Facebook
            </a>
        </div>
    </div>
</x-guest-layout>
