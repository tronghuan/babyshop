<?php

namespace Database\Seeders;

use App\Models\Combo;
use App\Models\FlashSale;
use App\Models\GiftCard;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Phase3Seeder extends Seeder
{
    public function run(): void
    {
        $this->seedPromotions();
        $this->seedFlashSale();
        $this->seedCombo();
        $this->seedGiftCards();
        $this->seedCustomerExtras();
    }

    private function seedPromotions(): void
    {
        Promotion::updateOrCreate(
            ['code' => 'CHAOBE'],
            [
                'name' => 'Chào bé yêu - giảm 10%',
                'description' => 'Giảm 10% cho đơn hàng đầu tiên, tối đa 50.000đ.',
                'type' => 'percentage', 'value' => 10, 'max_discount' => 50000,
                'min_subtotal' => 200000, 'scope' => 'all',
                'is_auto' => false, 'usage_limit_per_user' => 1, 'is_active' => true,
            ],
        );

        Promotion::updateOrCreate(
            ['code' => 'GIAM50K'],
            [
                'name' => 'Giảm 50.000đ',
                'description' => 'Giảm ngay 50.000đ cho đơn từ 500.000đ.',
                'type' => 'fixed', 'value' => 50000, 'min_subtotal' => 500000,
                'scope' => 'all', 'is_auto' => false, 'is_active' => true,
            ],
        );

        Promotion::updateOrCreate(
            ['name' => 'Miễn phí ship đơn từ 300k'],
            [
                'code' => null,
                'description' => 'Tự động miễn phí vận chuyển cho đơn từ 300.000đ.',
                'type' => 'free_shipping', 'value' => 0, 'min_subtotal' => 300000,
                'scope' => 'all', 'is_auto' => true, 'stackable' => true, 'is_active' => true,
            ],
        );
    }

    private function seedFlashSale(): void
    {
        $sale = FlashSale::updateOrCreate(
            ['name' => 'Flash Sale cuối tuần'],
            [
                'starts_at' => Carbon::now()->subHour(),
                'ends_at' => Carbon::now()->addDays(2),
                'is_active' => true,
            ],
        );

        if ($sale->items()->count() === 0) {
            Product::inRandomOrder()->take(6)->get()->each(function (Product $p) use ($sale) {
                $base = (float) ($p->sale_price ?? $p->price);
                $sale->items()->create([
                    'product_id' => $p->id,
                    'sale_price' => round($base * 0.7, -2),   // giảm ~30%
                    'quantity_limit' => 20,
                    'sold_count' => random_int(0, 15),
                ]);
            });
        }
    }

    private function seedCombo(): void
    {
        $combo = Combo::updateOrCreate(
            ['slug' => 'combo-so-sinh-tiet-kiem'],
            [
                'name' => 'Combo sơ sinh tiết kiệm',
                'description' => 'Bộ sản phẩm thiết yếu cho bé sơ sinh với giá ưu đãi.',
                'combo_price' => 0, // cập nhật bên dưới
                'is_active' => true,
            ],
        );

        if ($combo->items()->count() === 0) {
            $products = Product::inRandomOrder()->take(3)->get();
            $original = 0;
            foreach ($products as $p) {
                $combo->items()->create(['product_id' => $p->id, 'quantity' => 1]);
                $original += (float) ($p->sale_price ?? $p->price);
            }
            // Giá combo = ~85% tổng giá gốc
            $combo->update(['combo_price' => round($original * 0.85, -3)]);
        }
    }

    private function seedGiftCards(): void
    {
        foreach (['GC-BABY-200K' => 200000, 'GC-BABY-500K' => 500000] as $code => $amount) {
            GiftCard::updateOrCreate(
                ['code' => $code],
                [
                    'initial_balance' => $amount,
                    'balance' => $amount,
                    'expires_at' => Carbon::now()->addYear(),
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedCustomerExtras(): void
    {
        $customer = User::where('email', 'khach@babyshop.vn')->first();
        if (! $customer) {
            return;
        }

        // Affiliate
        if (! $customer->affiliate) {
            $customer->affiliate()->create([
                'code' => 'MEBIM' . Str::upper(Str::random(4)),
                'commission_rate' => 5,
                'clicks' => random_int(5, 40),
            ]);
        }

        // Subscription mẫu
        $product = Product::inRandomOrder()->first();
        if ($product && $customer->subscriptions()->count() === 0) {
            $sub = new Subscription([
                'product_id' => $product->id,
                'quantity' => 2,
                'interval' => 'monthly',
                'status' => 'active',
                'price' => $product->effective_price,
            ]);
            $sub->user_id = $customer->id;
            $sub->next_delivery_at = Carbon::today()->addMonth();
            $sub->save();
        }
    }
}
