<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Thanh toán + vận chuyển thực tế trên đơn
        Schema::table('orders', function (Blueprint $table) {
            $table->string('transaction_id')->nullable()->after('payment_status');   // mã giao dịch cổng TT
            $table->string('shipping_carrier')->nullable()->after('shipping_method'); // mã hãng ship (ghn/ghtk...)
            $table->string('tracking_code')->nullable()->after('shipping_carrier');    // mã vận đơn
        });

        // Xác thực SĐT + đăng nhập mạng xã hội
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            $table->string('provider')->nullable()->after('phone_verified_at');       // google/facebook
            $table->string('provider_id')->nullable()->after('provider');
            $table->string('avatar')->nullable()->after('provider_id');
        });

        // Mã OTP đăng nhập qua SĐT
        Schema::create('phone_otps', function (Blueprint $table) {
            $table->id();
            $table->string('phone')->index();
            $table->string('code', 6);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_otps');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone_verified_at', 'provider', 'provider_id', 'avatar']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['transaction_id', 'shipping_carrier', 'tracking_code']);
        });
    }
};
