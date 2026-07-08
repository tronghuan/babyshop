<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/** SMS mô phỏng: ghi log thay vì gửi thật (khi chưa có nhà cung cấp SMS). */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info("[SMS mô phỏng] Gửi tới {$phone}: {$message}");
    }
}
