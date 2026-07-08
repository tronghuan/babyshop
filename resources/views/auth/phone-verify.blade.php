<x-guest-layout>
    <h2 class="text-lg font-semibold text-gray-800 mb-1">Nhập mã OTP</h2>
    <p class="text-sm text-gray-500 mb-4">Mã xác thực đã gửi tới <b>{{ $phone }}</b></p>

    @if (session('demo_otp'))
        <div class="mb-4 text-sm bg-amber-50 text-amber-700 rounded-lg px-3 py-2">
            🔧 Chế độ demo — mã OTP của bạn: <b>{{ session('demo_otp') }}</b>
        </div>
    @endif
    @if (session('error'))
        <div class="mb-4 text-sm text-red-600">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('phone.verify') }}">
        @csrf
        <div>
            <x-input-label for="code" value="Mã OTP (6 số)" />
            <x-text-input id="code" class="block mt-1 w-full tracking-widest text-center" type="text"
                          name="code" required autofocus maxlength="6" inputmode="numeric" placeholder="______" />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('phone.login') }}">
                Đổi số điện thoại
            </a>
            <x-primary-button>Xác nhận</x-primary-button>
        </div>
    </form>
</x-guest-layout>
