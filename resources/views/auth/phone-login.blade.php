<x-guest-layout>
    <h2 class="text-lg font-semibold text-gray-800 mb-4">Đăng nhập bằng số điện thoại</h2>

    @if (session('success'))
        <div class="mb-4 text-sm text-green-600">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('phone.login.request') }}">
        @csrf
        <div>
            <x-input-label for="phone" value="Số điện thoại" />
            <x-text-input id="phone" class="block mt-1 w-full" type="text" name="phone" :value="old('phone')"
                          required autofocus placeholder="VD: 0912345678" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('login') }}">
                Đăng nhập bằng email
            </a>
            <x-primary-button>Gửi mã OTP</x-primary-button>
        </div>
    </form>
</x-guest-layout>
