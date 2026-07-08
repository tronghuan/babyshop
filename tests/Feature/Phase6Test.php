<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\PhoneOtp;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Payment\MockGateway;
use App\Services\Payment\PaymentManager;
use App\Services\Payment\VnpayGateway;
use App\Services\Shipping\ShippingCarrierManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6Test extends TestCase
{
    use RefreshDatabase;

    private function product(): Product
    {
        $cat = Category::firstOrCreate(['slug' => 'c'], ['name' => 'C']);
        $p = Product::create([
            'category_id' => $cat->id, 'name' => 'P' . uniqid(), 'slug' => 'p-' . uniqid(),
            'price' => 200000, 'gender' => 'unisex', 'is_active' => true,
        ]);
        ProductVariant::create(['product_id' => $p->id, 'sku' => 'S' . uniqid(), 'name' => 'M', 'stock' => 30]);
        return $p;
    }

    private function checkout(string $method)
    {
        $user = User::create(['name' => 'U', 'email' => 'buy' . uniqid() . '@e.vn', 'password' => bcrypt('x')]);
        $this->actingAs($user);
        $p = $this->product();
        $this->post('/gio-hang/them', ['product_id' => $p->id, 'variant_id' => $p->variants->first()->id, 'quantity' => 1]);

        return $this->post('/thanh-toan', [
            'customer_name' => 'U', 'customer_phone' => '0900000000', 'customer_email' => 'buy@e.vn',
            'province' => 'Hà Nội', 'district' => 'D', 'ward' => 'W', 'address_line' => 'A',
            'payment_method' => $method,
        ]);
    }

    public function test_cod_checkout_goes_to_success(): void
    {
        $this->checkout('cod')
            ->assertRedirectContains('/dat-hang-thanh-cong/');
    }

    public function test_online_checkout_redirects_to_gateway(): void
    {
        $this->checkout('bank');
        $order = Order::latest('id')->first();
        $this->assertNotNull($order);
        $this->assertEquals('pending', $order->payment_status);
        // Mock gateway → trang thanh toán mô phỏng
        $this->get('/thanh-toan/mo-phong/' . $order->order_number)->assertOk();
    }

    public function test_mock_payment_success_marks_order_paid(): void
    {
        $this->checkout('momo');
        $order = Order::latest('id')->first();

        $this->post('/thanh-toan/mo-phong/' . $order->order_number, ['status' => 'success'])
            ->assertRedirectContains('/dat-hang-thanh-cong/');

        $order->refresh();
        $this->assertEquals('paid', $order->payment_status);
        $this->assertNotNull($order->transaction_id);
        $this->assertEquals('confirmed', $order->status);
    }

    public function test_mock_payment_failure_keeps_pending(): void
    {
        $this->checkout('zalopay');
        $order = Order::latest('id')->first();

        $this->post('/thanh-toan/mo-phong/' . $order->order_number, ['status' => 'fail']);

        $this->assertEquals('failed', $order->refresh()->payment_status);
    }

    public function test_payment_manager_resolves_gateways(): void
    {
        $manager = app(PaymentManager::class);
        $this->assertInstanceOf(MockGateway::class, $manager->for('bank'));

        config()->set('services.vnpay', ['tmn_code' => 'TEST', 'hash_secret' => 'SECRET', 'url' => 'https://vnp.test/pay']);
        $gw = $manager->for('bank');
        $this->assertInstanceOf(VnpayGateway::class, $gw);

        $order = Order::create([
            'order_number' => 'BSVNP1', 'customer_name' => 'U', 'customer_phone' => '0900000000',
            'province' => 'HN', 'district' => 'D', 'ward' => 'W', 'address_line' => 'A',
            'subtotal' => 200000, 'total' => 200000, 'status' => 'pending',
        ]);
        $url = $gw->pay($order);
        $this->assertStringContainsString('vnp_SecureHash=', $url);
        $this->assertStringContainsString('vnp_TxnRef=BSVNP1', $url);
    }

    public function test_shipping_carrier_creates_tracking(): void
    {
        $manager = app(ShippingCarrierManager::class);
        $this->assertArrayHasKey('ghn', $manager->options());

        $order = Order::create([
            'order_number' => 'BSSHIP1', 'customer_name' => 'U', 'customer_phone' => '0900000000',
            'province' => 'HN', 'district' => 'D', 'ward' => 'W', 'address_line' => 'A',
            'subtotal' => 200000, 'total' => 200000, 'status' => 'confirmed',
        ]);
        $tracking = $manager->get('ghn')->createShipment($order);
        $this->assertStringStartsWith('GHN', $tracking);
    }

    public function test_phone_otp_login_flow(): void
    {
        $this->post('/dang-nhap/otp', ['phone' => '0912345678'])->assertRedirect(route('phone.verify.form'));
        $otp = PhoneOtp::where('phone', '0912345678')->latest()->first();
        $this->assertNotNull($otp);

        $this->post('/dang-nhap/otp/xac-thuc', ['code' => $otp->code])->assertRedirect();
        $this->assertAuthenticated();

        $user = User::where('phone', '0912345678')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->phone_verified_at);
    }

    public function test_invalid_otp_rejected(): void
    {
        $this->post('/dang-nhap/otp', ['phone' => '0912345678']);
        $this->post('/dang-nhap/otp/xac-thuc', ['code' => '000000']);
        $this->assertGuest();
    }

    public function test_social_login_mock_creates_user(): void
    {
        $this->get('/dang-nhap/google/redirect')->assertRedirect();
        $this->get('/dang-nhap/google/callback')->assertRedirect();

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['provider' => 'google', 'provider_id' => 'mock-google']);
    }
}
