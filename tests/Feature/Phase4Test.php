<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MembershipTier;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\LoyaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4Test extends TestCase
{
    use RefreshDatabase;

    private function product(float $price = 300000, int $stock = 50): Product
    {
        $cat = Category::firstOrCreate(['slug' => 'x'], ['name' => 'X']);
        $p = Product::create([
            'category_id' => $cat->id, 'name' => 'P' . uniqid(), 'slug' => 'p-' . uniqid(),
            'price' => $price, 'gender' => 'unisex', 'is_active' => true,
        ]);
        ProductVariant::create(['product_id' => $p->id, 'sku' => 'S' . uniqid(), 'name' => 'M', 'stock' => $stock]);
        return $p;
    }

    private function order(User $user, float $subtotal): Order
    {
        return Order::create([
            'order_number' => Order::generateNumber(), 'user_id' => $user->id,
            'customer_name' => 'X', 'customer_phone' => '0900000000',
            'province' => 'HN', 'district' => 'D', 'ward' => 'W', 'address_line' => 'A',
            'subtotal' => $subtotal, 'total' => $subtotal, 'status' => 'pending',
        ]);
    }

    public function test_points_awarded_when_order_delivered(): void
    {
        $user = User::create(['name' => 'U', 'email' => 'e1@e.vn', 'password' => bcrypt('x')]);
        $order = $this->order($user, 100000);   // 100k / 10k = 10 điểm

        $order->changeStatus('delivered');

        $this->assertEquals(10, $user->fresh()->points_balance);
        $this->assertEquals(10, $order->fresh()->points_earned);
        $this->assertDatabaseHas('loyalty_transactions', ['order_id' => $order->id, 'type' => 'earn', 'points' => 10]);
    }

    public function test_tier_multiplier_boosts_earned_points(): void
    {
        $tier = MembershipTier::create(['name' => 'VIP', 'slug' => 'vip', 'min_points' => 0, 'earn_multiplier' => 2, 'is_active' => true]);
        $user = User::create(['name' => 'U', 'email' => 'e2@e.vn', 'password' => bcrypt('x'), 'membership_tier_id' => $tier->id]);
        $order = $this->order($user, 100000);

        $order->changeStatus('delivered');

        $this->assertEquals(20, $user->fresh()->points_balance);   // 10 * 2
    }

    public function test_award_is_idempotent(): void
    {
        $user = User::create(['name' => 'U', 'email' => 'e3@e.vn', 'password' => bcrypt('x')]);
        $order = $this->order($user, 100000);

        app(LoyaltyService::class)->awardForOrder($order);
        app(LoyaltyService::class)->awardForOrder($order);   // gọi lần 2 không cộng thêm

        $this->assertEquals(10, $user->fresh()->points_balance);
    }

    public function test_tier_recalculated_by_lifetime_points(): void
    {
        MembershipTier::create(['name' => 'Bạc', 'slug' => 'bac', 'min_points' => 500, 'is_active' => true]);
        MembershipTier::create(['name' => 'Vàng', 'slug' => 'vang', 'min_points' => 2000, 'is_active' => true]);
        $user = User::create(['name' => 'U', 'email' => 'e4@e.vn', 'password' => bcrypt('x'), 'lifetime_points' => 800]);

        $tier = app(LoyaltyService::class)->recalculateTier($user);
        $this->assertEquals('Bạc', $tier->name);
    }

    public function test_redeem_points_at_checkout(): void
    {
        $user = User::create([
            'name' => 'U', 'email' => 'e5@e.vn', 'password' => bcrypt('x'),
            'points_balance' => 100, 'lifetime_points' => 100,
        ]);
        $p = $this->product(300000);
        $variant = $p->variants->first();

        $this->actingAs($user);
        $this->post('/gio-hang/them', ['product_id' => $p->id, 'variant_id' => $variant->id, 'quantity' => 1]);
        $this->post('/thanh-toan/diem-thuong', ['points' => 100]);
        $this->post('/thanh-toan', [
            'customer_name' => 'U', 'customer_phone' => '0900000000',
            'province' => 'Hà Nội', 'district' => 'D', 'ward' => 'W', 'address_line' => 'A',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $order = Order::latest('id')->first();
        $this->assertEquals(100, $order->points_redeemed);
        $this->assertEquals(100000, (float) $order->loyalty_discount);   // 100 điểm * 1000
        $this->assertEquals(0, $user->fresh()->points_balance);          // đã trừ
    }

    public function test_checkout_page_renders_with_items(): void
    {
        $user = User::create([
            'name' => 'U', 'email' => 'e7@e.vn', 'password' => bcrypt('x'), 'points_balance' => 500,
        ]);
        $p = $this->product(300000);
        $variant = $p->variants->first();

        $this->actingAs($user);
        $this->post('/gio-hang/them', ['product_id' => $p->id, 'variant_id' => $variant->id, 'quantity' => 1]);

        $this->get('/thanh-toan')->assertOk();   // render đầy đủ (coupon/gift card/điểm)
    }

    public function test_loyalty_page_and_admin_tier_render(): void
    {
        $user = User::create(['name' => 'U', 'email' => 'e6@e.vn', 'password' => bcrypt('x'), 'points_balance' => 50]);
        MembershipTier::create(['name' => 'Đồng', 'slug' => 'dong', 'min_points' => 0, 'is_active' => true]);
        $this->actingAs($user)->get('/tai-khoan/diem-thuong')->assertOk();

        $admin = User::create(['name' => 'A', 'email' => 'adm@a.vn', 'password' => bcrypt('x'), 'is_admin' => true]);
        $this->actingAs($admin)->get('/admin/membership-tiers')->assertOk();
        $this->actingAs($admin)->get('/admin/membership-tiers/create')->assertOk();
    }
}
