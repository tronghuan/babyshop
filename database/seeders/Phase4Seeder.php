<?php

namespace Database\Seeders;

use App\Models\MembershipTier;
use App\Models\User;
use App\Services\LoyaltyService;
use Illuminate\Database\Seeder;

class Phase4Seeder extends Seeder
{
    public function run(): void
    {
        $tiers = [
            ['name' => 'Đồng',      'min_points' => 0,    'earn_multiplier' => 1.0,  'discount_percent' => 0, 'color' => '#cd7f32', 'benefits' => 'Tích điểm cơ bản khi mua sắm.'],
            ['name' => 'Bạc',       'min_points' => 500,  'earn_multiplier' => 1.1,  'discount_percent' => 2, 'color' => '#9ca3af', 'benefits' => 'Nhân điểm x1.1, giảm 2% mọi đơn.'],
            ['name' => 'Vàng',      'min_points' => 2000, 'earn_multiplier' => 1.25, 'discount_percent' => 5, 'color' => '#f59e0b', 'benefits' => 'Nhân điểm x1.25, giảm 5%, ưu tiên hỗ trợ.'],
            ['name' => 'Kim cương', 'min_points' => 5000, 'earn_multiplier' => 1.5,  'discount_percent' => 8, 'color' => '#38bdf8', 'benefits' => 'Nhân điểm x1.5, giảm 8%, quà sinh nhật đặc biệt.'],
        ];

        foreach ($tiers as $i => $t) {
            MembershipTier::updateOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($t['name'])],
                [...$t, 'sort_order' => $i, 'is_active' => true],
            );
        }

        // Tặng điểm mẫu cho khách hàng demo
        $customer = User::where('email', 'khach@babyshop.vn')->first();
        if ($customer && $customer->loyaltyTransactions()->count() === 0) {
            $customer->loyaltyTransactions()->create([
                'type' => 'adjust',
                'points' => 1200,
                'description' => 'Điểm khởi tạo (dữ liệu mẫu)',
            ]);
            $customer->update(['points_balance' => 1200, 'lifetime_points' => 1200]);
            app(LoyaltyService::class)->recalculateTier($customer->fresh());
        }
    }
}
