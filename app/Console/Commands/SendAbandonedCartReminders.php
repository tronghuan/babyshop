<?php

namespace App\Console\Commands;

use App\Mail\AbandonedCartMail;
use App\Models\Cart;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendAbandonedCartReminders extends Command
{
    protected $signature = 'cart:abandoned {--minutes=60 : Số phút giỏ không hoạt động}';

    protected $description = 'Gửi email nhắc khách hàng có giỏ hàng bỏ quên';

    public function handle(): int
    {
        $threshold = now()->subMinutes((int) $this->option('minutes'));

        $carts = Cart::query()
            ->whereNotNull('user_id')
            ->whereNull('reminded_at')
            ->where('updated_at', '<=', $threshold)
            ->whereHas('items')
            ->with(['user', 'items.product', 'items.variant'])
            ->get();

        $sent = 0;
        foreach ($carts as $cart) {
            if (! $cart->user?->email) {
                continue;
            }
            Mail::to($cart->user->email)->queue(new AbandonedCartMail($cart, $cart->user->name ?? 'bạn'));
            $cart->update(['reminded_at' => now()]);
            $sent++;
        }

        $this->info("Đã gửi {$sent} email nhắc giỏ bỏ quên.");

        return self::SUCCESS;
    }
}
