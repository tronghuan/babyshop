<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- Khuyến mãi / Cart rules / Mã giảm giá ----
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable()->unique();          // null = quy tắc tự động (cart rule)
            $table->text('description')->nullable();
            $table->enum('type', ['percentage', 'fixed', 'free_shipping'])->default('percentage');
            $table->decimal('value', 12, 2)->default(0);           // % hoặc số tiền
            $table->decimal('max_discount', 12, 2)->nullable();    // trần giảm cho %
            $table->decimal('min_subtotal', 12, 2)->nullable();    // điều kiện đơn tối thiểu
            $table->enum('scope', ['all', 'category', 'product'])->default('all');
            $table->json('scope_ids')->nullable();                 // id danh mục / sản phẩm áp dụng
            $table->boolean('is_auto')->default(false);            // tự động áp (không cần mã)
            $table->boolean('stackable')->default(false);          // cho phép cộng dồn với KM khác
            $table->unsignedInteger('usage_limit')->nullable();    // tổng lượt dùng
            $table->unsignedInteger('used_count')->default(0);
            $table->unsignedInteger('usage_limit_per_user')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'is_auto']);
        });

        Schema::create('promotion_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->timestamps();
            $table->index(['promotion_id', 'user_id']);
        });

        // ---- Flash sale ----
        Schema::create('flash_sales', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'starts_at', 'ends_at']);
        });

        Schema::create('flash_sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flash_sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('sale_price', 12, 2);
            $table->unsignedInteger('quantity_limit')->nullable();
            $table->unsignedInteger('sold_count')->default(0);
            $table->timestamps();
            $table->index(['product_id', 'product_variant_id']);
        });

        // ---- Combo ----
        Schema::create('combos', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->decimal('combo_price', 12, 2)->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('combo_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('combo_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();
        });

        // ---- Gift card ----
        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->decimal('initial_balance', 12, 2);
            $table->decimal('balance', 12, 2);
            $table->foreignId('issued_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_email')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('gift_card_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['issue', 'redeem', 'refund'])->default('redeem');
            $table->decimal('amount', 12, 2);      // dương = nạp/hoàn, âm = tiêu
            $table->timestamps();
        });

        // ---- Affiliate / Referral ----
        Schema::create('affiliates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code')->unique();
            $table->decimal('commission_rate', 5, 2)->default(5);  // %
            $table->decimal('total_earned', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('affiliate_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('order_total', 12, 2)->default(0);
            $table->decimal('commission', 12, 2)->default(0);
            $table->enum('status', ['pending', 'approved', 'rejected', 'paid'])->default('pending');
            $table->timestamps();
        });

        // ---- Subscription (giao hàng định kỳ) ----
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->enum('interval', ['weekly', 'biweekly', 'monthly'])->default('monthly');
            $table->date('next_delivery_at')->nullable();
            $table->enum('status', ['active', 'paused', 'cancelled'])->default('active');
            $table->decimal('price', 12, 2)->default(0);   // giá chốt tại thời điểm đăng ký
            $table->timestamps();
            $table->index(['status', 'next_delivery_at']);
        });

        // ---- Bổ sung cột cho orders (liên kết KM/GC/affiliate) ----
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('promotion_id')->nullable()->after('discount')->constrained()->nullOnDelete();
            $table->string('coupon_code')->nullable()->after('promotion_id');
            $table->decimal('gift_card_amount', 12, 2)->default(0)->after('coupon_code');
            $table->foreignId('gift_card_id')->nullable()->after('gift_card_amount')->constrained()->nullOnDelete();
            $table->foreignId('affiliate_id')->nullable()->after('gift_card_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promotion_id');
            $table->dropColumn('coupon_code');
            $table->dropColumn('gift_card_amount');
            $table->dropConstrainedForeignId('gift_card_id');
            $table->dropConstrainedForeignId('affiliate_id');
        });
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('affiliate_conversions');
        Schema::dropIfExists('affiliates');
        Schema::dropIfExists('gift_card_transactions');
        Schema::dropIfExists('gift_cards');
        Schema::dropIfExists('combo_items');
        Schema::dropIfExists('combos');
        Schema::dropIfExists('flash_sale_items');
        Schema::dropIfExists('flash_sales');
        Schema::dropIfExists('promotion_usages');
        Schema::dropIfExists('promotions');
    }
};
