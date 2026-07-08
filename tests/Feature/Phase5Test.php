<?php

namespace Tests\Feature;

use App\Mail\AbandonedCartMail;
use App\Mail\BabyBirthdayMail;
use App\Mail\BackInStockMail;
use App\Mail\OrderPlacedMail;
use App\Models\Address;
use App\Models\BabyProfile;
use App\Models\BackInStockRequest;
use App\Models\Cart;
use App\Models\Category;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class Phase5Test extends TestCase
{
    use RefreshDatabase;

    private function product(float $price = 300000, int $stock = 50): Product
    {
        $cat = Category::firstOrCreate(['slug' => 'c'], ['name' => 'C']);
        $p = Product::create([
            'category_id' => $cat->id, 'name' => 'P' . uniqid(), 'slug' => 'p-' . uniqid(),
            'price' => $price, 'gender' => 'unisex', 'is_active' => true,
        ]);
        ProductVariant::create(['product_id' => $p->id, 'sku' => 'S' . uniqid(), 'name' => 'M', 'stock' => $stock]);
        return $p;
    }

    public function test_order_confirmation_email_queued_on_checkout(): void
    {
        Mail::fake();
        $user = User::create(['name' => 'U', 'email' => 'buy@e.vn', 'password' => bcrypt('x')]);
        $p = $this->product();

        $this->actingAs($user);
        $this->post('/gio-hang/them', ['product_id' => $p->id, 'variant_id' => $p->variants->first()->id, 'quantity' => 1]);
        $this->post('/thanh-toan', [
            'customer_name' => 'U', 'customer_phone' => '0900000000', 'customer_email' => 'buy@e.vn',
            'province' => 'Hà Nội', 'district' => 'D', 'ward' => 'W', 'address_line' => 'A', 'payment_method' => 'cod',
        ])->assertRedirect();

        Mail::assertQueued(OrderPlacedMail::class);
    }

    public function test_abandoned_cart_command(): void
    {
        Mail::fake();
        $user = User::create(['name' => 'U', 'email' => 'ab@e.vn', 'password' => bcrypt('x')]);
        $p = $this->product();
        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['product_id' => $p->id, 'quantity' => 1, 'price' => 300000]);
        DB::table('carts')->where('id', $cart->id)->update(['updated_at' => now()->subHours(3)]);

        $this->artisan('cart:abandoned')->assertSuccessful();

        Mail::assertQueued(AbandonedCartMail::class);
        $this->assertNotNull($cart->fresh()->reminded_at);

        // Chạy lần 2 không gửi thêm
        Mail::fake();
        $this->artisan('cart:abandoned')->assertSuccessful();
        Mail::assertNothingQueued();
    }

    public function test_baby_birthday_command_sends_and_creates_coupon(): void
    {
        Mail::fake();
        $user = User::create(['name' => 'Mom', 'email' => 'mom@e.vn', 'password' => bcrypt('x')]);
        BabyProfile::create([
            'user_id' => $user->id, 'name' => 'Bé Na', 'gender' => 'girl',
            'birthday' => now()->subYears(1),   // sinh nhật hôm nay (1 tuổi)
        ]);

        $this->artisan('babies:birthday')->assertSuccessful();

        Mail::assertQueued(BabyBirthdayMail::class);
        $this->assertDatabaseHas('promotions', ['name' => 'Quà sinh nhật bé Bé Na']);
    }

    public function test_subscription_process_creates_order(): void
    {
        $user = User::create(['name' => 'U', 'email' => 'sub@e.vn', 'password' => bcrypt('x')]);
        Address::create([
            'user_id' => $user->id, 'receiver_name' => 'U', 'phone' => '0900000000',
            'province' => 'HN', 'district' => 'D', 'ward' => 'W', 'address_line' => 'A', 'is_default' => true,
        ]);
        $p = $this->product();
        $sub = new Subscription([
            'product_id' => $p->id, 'product_variant_id' => $p->variants->first()->id,
            'quantity' => 2, 'interval' => 'monthly', 'status' => 'active', 'price' => 300000,
        ]);
        $sub->user_id = $user->id;
        $sub->next_delivery_at = now()->subDay();
        $sub->save();

        $this->artisan('subscriptions:process')->assertSuccessful();

        $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'subtotal' => 600000]);
        $this->assertTrue($sub->fresh()->next_delivery_at->isFuture());
    }

    public function test_back_in_stock_notification(): void
    {
        $p = $this->product(100000, 0);   // hết hàng
        $variant = $p->variants->first();
        BackInStockRequest::create(['product_id' => $p->id, 'product_variant_id' => $variant->id, 'email' => 'want@e.vn']);

        Mail::fake();
        $variant->update(['stock' => 10]);   // có hàng lại → observer

        Mail::assertQueued(BackInStockMail::class);
        $this->assertNotNull(BackInStockRequest::first()->notified_at);
    }

    public function test_newsletter_subscribe_and_unsubscribe(): void
    {
        $this->post('/newsletter/dang-ky', ['email' => 'new@e.vn'])->assertRedirect();
        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'new@e.vn', 'is_active' => true]);

        $sub = NewsletterSubscriber::where('email', 'new@e.vn')->first();
        $this->get('/newsletter/huy/' . $sub->token)->assertRedirect();
        $this->assertFalse($sub->fresh()->is_active);
    }

    public function test_newsletter_admin_pages_render(): void
    {
        $admin = User::create(['name' => 'A', 'email' => 'adm@e.vn', 'password' => bcrypt('x'), 'is_admin' => true]);
        $this->actingAs($admin)->get('/admin/newsletters')->assertOk();
        $this->actingAs($admin)->get('/admin/newsletters/create')->assertOk();
        $this->actingAs($admin)->get('/admin/newsletter-subscribers')->assertOk();
    }
}
