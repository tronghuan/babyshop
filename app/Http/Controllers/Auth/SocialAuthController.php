<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Đăng nhập mạng xã hội. Khi chưa cắm khóa (hoặc chưa cài Laravel Socialite),
 * chạy ở chế độ MÔ PHỎNG để demo được ngay. Cắm khóa + cài socialite để dùng thật.
 */
class SocialAuthController extends Controller
{
    private const PROVIDERS = ['google', 'facebook'];

    public function redirect(string $provider)
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        // TODO (thật): return Socialite::driver($provider)->redirect();
        // Mô phỏng: sang thẳng callback.
        return redirect()->route('social.callback', ['provider' => $provider, 'mock' => 1]);
    }

    public function callback(Request $request, string $provider)
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        // TODO (thật): $sUser = Socialite::driver($provider)->user();
        // Mô phỏng một tài khoản ổn định theo provider:
        $providerId = 'mock-' . $provider;
        $label = ucfirst($provider);
        $email = "demo.{$provider}@babyshop.local";
        $name = "Người dùng {$label}";

        $user = User::where('provider', $provider)->where('provider_id', $providerId)->first()
            ?? User::where('email', $email)->first();

        if (! $user) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => bcrypt(str()->random(32)),
                'provider' => $provider,
                'provider_id' => $providerId,
            ]);
        } else {
            $user->forceFill(['provider' => $provider, 'provider_id' => $providerId])->save();
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('shop.home'))
            ->with('success', "Đăng nhập bằng {$label} thành công! (chế độ demo)");
    }
}
