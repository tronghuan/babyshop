<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Combo;
use App\Models\FlashSale;
use App\Models\GiftCard;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\User;
use App\Services\CartPricingService;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3Test extends TestCase
{
    use RefreshDatabase;

    private function product(float $price = 100000, int $stock = 50): Product
    {
        $cat = Category::firstOrCreate(['slug' => 'do'], ['name' => 'Đồ']);
        $p = Product::create([
            'category_id' => $cat->id, 'name' => 'SP ' . uniqid(), 'slug' => 'sp-' . uniqid(),
            'price' => $price, 'gender' => 'unisex', 'is_active' => true,
        ]);
        ProductVariant::create([
            'product_id' => $p->id, 'sku' => 'SKU' . uniqid(), 'name' => 'M', 'stock' => $stock,
        ]);
        return $p;
    }

    private function cartWith(Product $p, int $qty, float $price): Cart
    {
        $cart = Cart::create(['session_id' => 'test' . uniqid()]);
        $cart->items()->create([
            'product_id' => $p->id, 'quantity' => $qty, 'price' => $price,
        ]);
        return $cart->fresh('items.product');
    }

    public function test_percentage_coupon_with_cap_and_min(): void
    {
        Promotion::create([
            'name' => 'C10', 'code' => 'C10', 'type' => 'percentage', 'value' => 10,
            'max_discount' => 50000, 'min_subtotal' => 200000, 'scope' => 'all', 'is_active' => true,
        ]);
        $p = $this->product(300000);
        $cart = $this->cartWith($p, 1, 300000);

        $r = app(CartPricingService::class)->price($cart, 30000, 'C10');
        $this->assertEquals(30000, $r['discount']);   // 10% * 300k = 30k (< cap 50k)
        $this->assertNull($r['coupon_error']);
    }

    public function test_coupon_below_min_is_rejected(): void
    {
        Promotion::create([
            'name' => 'C', 'code' => 'BIG', 'type' => 'fixed', 'value' => 50000,
            'min_subtotal' => 500000, 'scope' => 'all', 'is_active' => true,
        ]);
        $p = $this->product(100000);
        $cart = $this->cartWith($p, 1, 100000);

        $r = app(CartPricingService::class)->price($cart, 30000, 'BIG');
        $this->assertNotNull($r['coupon_error']);
        $this->assertEquals(0, $r['discount']);
    }

    public function test_auto_free_shipping_rule(): void
    {
        Promotion::create([
            'name' => 'Freeship', 'code' => null, 'type' => 'free_shipping', 'value' => 0,
            'min_subtotal' => 300000, 'scope' => 'all', 'is_auto' => true, 'is_active' => true,
        ]);
        $p = $this->product(400000);
        $cart = $this->cartWith($p, 1, 400000);

        $r = app(CartPricingService::class)->price($cart, 30000);
        $this->assertTrue($r['free_shipping']);
        $this->assertEquals(0, $r['shipping_fee']);
    }

    public function test_gift_card_reduces_total(): void
    {
        $gc = GiftCard::create(['code' => 'GCX', 'initial_balance' => 200000, 'balance' => 200000, 'is_active' => true]);
        $p = $this->product(300000);
        $cart = $this->cartWith($p, 1, 300000);

        $r = app(CartPricingService::class)->price($cart, 0, null, 'GCX');
        $this->assertEquals(200000, $r['gift_card_amount']);
        $this->assertEquals(100000, $r['total']);   // 300k - 200k
    }

    public function test_flash_sale_overrides_effective_price(): void
    {
        $p = $this->product(200000);
        $sale = FlashSale::create([
            'name' => 'FS', 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(), 'is_active' => true,
        ]);
        $sale->items()->create(['product_id' => $p->id, 'sale_price' => 120000]);

        $this->assertEquals(120000, $p->fresh()->effective_price);
        $this->assertTrue($p->fresh()->has_discount);
    }

    public function test_add_combo_to_cart_matches_combo_price(): void
    {
        $a = $this->product(100000);
        $b = $this->product(200000);
        $combo = Combo::create(['name' => 'Cb', 'slug' => 'cb', 'combo_price' => 255000, 'is_active' => true]);
        $combo->items()->create(['product_id' => $a->id, 'quantity' => 1]);
        $combo->items()->create(['product_id' => $b->id, 'quantity' => 1]);

        $user = User::create(['name' => 'U', 'email' => 'u@u.vn', 'password' => bcrypt('x')]);
        $this->actingAs($user);
        app(CartService::class)->addCombo($combo->fresh('items.product'));

        $cart = app(CartService::class)->current()->fresh('items');
        $this->assertEqualsWithDelta(255000, $cart->subtotal, 1.0);
    }

    public function test_subscription_store_and_affiliate_register(): void
    {
        $user = User::create(['name' => 'U', 'email' => 'u2@u.vn', 'password' => bcrypt('x')]);
        $p = $this->product(150000);

        $this->actingAs($user)->post('/tai-khoan/dinh-ky', [
            'product_id' => $p->id, 'quantity' => 2, 'interval' => 'monthly',
        ])->assertRedirect();
        $this->assertDatabaseHas('subscriptions', ['user_id' => $user->id, 'product_id' => $p->id, 'quantity' => 2]);

        $this->actingAs($user)->post('/tai-khoan/affiliate/dang-ky')->assertRedirect();
        $this->assertNotNull($user->fresh()->affiliate);
    }

    public function test_checkout_applies_discount_and_records_usage(): void
    {
        $promo = Promotion::create([
            'name' => 'D', 'code' => 'D20', 'type' => 'fixed', 'value' => 20000, 'scope' => 'all', 'is_active' => true,
        ]);
        $user = User::create(['name' => 'Buyer', 'email' => 'buy@u.vn', 'password' => bcrypt('x')]);
        $p = $this->product(300000);
        $variant = $p->variants->first();

        $this->actingAs($user);
        $this->post('/gio-hang/them', ['product_id' => $p->id, 'variant_id' => $variant->id, 'quantity' => 1]);
        $this->post('/thanh-toan/ma-giam-gia', ['coupon_code' => 'D20']);

        $this->post('/thanh-toan', [
            'customer_name' => 'Buyer', 'customer_phone' => '0900000000',
            'province' => 'Hà Nội', 'district' => 'Q1', 'ward' => 'P1', 'address_line' => '1 St',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $order = \App\Models\Order::latest('id')->first();
        $this->assertEquals(20000, (float) $order->discount);
        $this->assertEquals('D20', $order->coupon_code);
        $this->assertDatabaseHas('promotion_usages', ['promotion_id' => $promo->id, 'order_id' => $order->id]);
        $this->assertEquals(1, $promo->fresh()->used_count);
    }

    public function test_filament_phase3_admin_pages_render(): void
    {
        $admin = User::create(['name' => 'A', 'email' => 'a@a.vn', 'password' => bcrypt('x'), 'is_admin' => true]);

        foreach ([
            '/admin/promotions', '/admin/promotions/create',
            '/admin/flash-sales', '/admin/flash-sales/create',
            '/admin/combos', '/admin/combos/create',
            '/admin/gift-cards', '/admin/gift-cards/create',
            '/admin/affiliates',
            '/admin/subscriptions',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
