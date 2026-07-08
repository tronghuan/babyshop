<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Sms\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PhoneLoginController extends Controller
{
    public function __construct(private OtpService $otp)
    {
    }

    public function showForm()
    {
        return view('auth.phone-login');
    }

    public function requestOtp(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^0\d{9}$/'],
        ], [], ['phone' => 'số điện thoại']);

        $code = $this->otp->request($data['phone']);
        session(['otp_phone' => $data['phone']]);

        return redirect()->route('phone.verify.form')
            ->with('success', 'Mã OTP đã được gửi tới ' . $data['phone'])
            ->with('demo_otp', $this->otp->isDemoMode() ? $code : null);
    }

    public function verifyForm(Request $request)
    {
        if (! session('otp_phone')) {
            return redirect()->route('phone.login');
        }

        return view('auth.phone-verify', ['phone' => session('otp_phone')]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);
        $phone = session('otp_phone');

        if (! $phone || ! $this->otp->verify($phone, $data['code'])) {
            return back()->with('error', 'Mã OTP không đúng hoặc đã hết hạn.');
        }

        $user = User::where('phone', $phone)->first()
            ?? User::create([
                'name' => 'Khách ' . substr($phone, -4),
                'phone' => $phone,
                'email' => 'sdt_' . $phone . '@babyshop.local',
                'password' => bcrypt(str()->random(32)),
            ]);
        $user->forceFill(['phone_verified_at' => now()])->save();

        Auth::login($user, remember: true);
        session()->forget('otp_phone');
        $request->session()->regenerate();

        return redirect()->intended(route('shop.home'))->with('success', 'Đăng nhập thành công!');
    }
}
