<?php

namespace App\Services\Sms;

use App\Models\PhoneOtp;

class OtpService
{
    public function __construct(private SmsSender $sms)
    {
    }

    /** Sinh và gửi mã OTP cho số điện thoại. Trả về mã (tiện cho môi trường demo). */
    public function request(string $phone): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        PhoneOtp::create([
            'phone' => $phone,
            'code' => $code,
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->sms->send($phone, "Ma OTP dang nhap Babyshop cua ban la: {$code} (het han sau 5 phut).");

        return $code;
    }

    /** Kiểm tra mã OTP; hợp lệ thì đánh dấu đã dùng. */
    public function verify(string $phone, string $code): bool
    {
        $otp = PhoneOtp::where('phone', $phone)
            ->where('code', $code)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (! $otp) {
            return false;
        }

        $otp->update(['consumed_at' => now()]);

        return true;
    }

    /** Môi trường demo (chưa có SMS thật) → hiện mã trên màn hình để tiện thử. */
    public function isDemoMode(): bool
    {
        return config('services.sms.driver', 'log') === 'log';
    }
}
