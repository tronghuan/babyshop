<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hạng thành viên
        Schema::create('membership_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('min_points')->default(0);      // ngưỡng điểm tích lũy (lifetime)
            $table->decimal('earn_multiplier', 4, 2)->default(1);   // hệ số nhân điểm tích
            $table->decimal('discount_percent', 5, 2)->default(0);  // ưu đãi giảm giá theo hạng
            $table->string('color')->default('#9ca3af');
            $table->text('benefits')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Sổ cái điểm thưởng
        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['earn', 'redeem', 'adjust', 'expire'])->default('earn');
            $table->integer('points');                              // dương = cộng, âm = trừ
            $table->string('description')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'type']);
        });

        // Cột loyalty cho users
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('points_balance')->default(0)->after('is_admin');
            $table->unsignedInteger('lifetime_points')->default(0)->after('points_balance');
            $table->foreignId('membership_tier_id')->nullable()->after('lifetime_points')->constrained()->nullOnDelete();
        });

        // Cột loyalty cho orders
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('points_earned')->default(0)->after('affiliate_id');
            $table->unsignedInteger('points_redeemed')->default(0)->after('points_earned');
            $table->decimal('loyalty_discount', 12, 2)->default(0)->after('points_redeemed');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['points_earned', 'points_redeemed', 'loyalty_discount']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('membership_tier_id');
            $table->dropColumn(['points_balance', 'lifetime_points']);
        });
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('membership_tiers');
    }
};
