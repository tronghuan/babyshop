<?php

namespace Database\Seeders;

use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Database\Seeder;

class Phase5Seeder extends Seeder
{
    public function run(): void
    {
        // Người đăng ký bản tin mẫu
        $emails = ['me.bimsua@example.com', 'bome.tre@example.com', 'khach@babyshop.vn'];
        foreach ($emails as $email) {
            NewsletterSubscriber::firstOrCreate(['email' => $email], ['is_active' => true]);
        }

        // Đồng bộ khách đã có tài khoản vào danh sách (demo)
        User::whereNotNull('email')->where('is_admin', false)->limit(5)->get()->each(function (User $u) {
            NewsletterSubscriber::firstOrCreate(['email' => $u->email], ['name' => $u->name, 'is_active' => true]);
        });

        // Một bản tin nháp mẫu
        Newsletter::firstOrCreate(
            ['subject' => 'Ưu đãi tháng này tại Babyshop 🎁'],
            [
                'body' => "## Chào mẹ và bé!\n\nTháng này Babyshop có nhiều ưu đãi hấp dẫn:\n\n- Giảm đến **30%** cho tã bỉm\n- Mua combo tiết kiệm đến **15%**\n- Tích điểm đổi quà\n\nGhé thăm cửa hàng ngay nhé!",
            ],
        );
    }
}
