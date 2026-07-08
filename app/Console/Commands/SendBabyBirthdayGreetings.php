<?php

namespace App\Console\Commands;

use App\Mail\BabyBirthdayMail;
use App\Models\BabyProfile;
use App\Models\Promotion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SendBabyBirthdayGreetings extends Command
{
    protected $signature = 'babies:birthday';

    protected $description = 'Gửi lời chúc + quà sinh nhật cho các bé có sinh nhật hôm nay';

    public function handle(): int
    {
        $today = now();

        $babies = BabyProfile::query()
            ->whereNotNull('birthday')
            ->whereMonth('birthday', $today->month)
            ->whereDay('birthday', $today->day)
            ->with('user')
            ->get();

        $sent = 0;
        foreach ($babies as $baby) {
            if (! $baby->user?->email) {
                continue;
            }

            // Tạo mã quà sinh nhật riêng (giảm 50k, dùng 1 lần, hạn 30 ngày)
            $code = 'BDAY' . Str::upper(Str::random(5));
            Promotion::create([
                'name' => 'Quà sinh nhật bé ' . $baby->name,
                'code' => $code,
                'type' => 'fixed',
                'value' => 50000,
                'min_subtotal' => 150000,
                'scope' => 'all',
                'usage_limit' => 1,
                'ends_at' => $today->copy()->addDays(30),
                'is_active' => true,
            ]);

            Mail::to($baby->user->email)->queue(new BabyBirthdayMail($baby, $code));
            $sent++;
        }

        $this->info("Đã gửi {$sent} lời chúc sinh nhật.");

        return self::SUCCESS;
    }
}
