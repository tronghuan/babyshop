<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hướng dẫn chọn size (bảng size theo giới tính / độ tuổi)
        Schema::create('size_guides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->enum('gender', ['unisex', 'boy', 'girl'])->default('unisex');
            $table->text('description')->nullable();
            // Mỗi dòng: {"size":"S","age":"0-3 tháng","height":"50-59 cm","weight":"3-5 kg"}
            $table->json('rows')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Hồ sơ bé (thuộc về khách hàng)
        Schema::create('baby_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('gender', ['unisex', 'boy', 'girl'])->default('unisex');
            $table->date('birthday')->nullable();
            $table->decimal('height', 5, 1)->nullable();   // cm
            $table->decimal('weight', 5, 2)->nullable();   // kg
            $table->string('avatar')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index('user_id');
        });

        // Danh sách yêu thích / danh sách quà tặng (registry)
        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name')->default('Yêu thích');
            $table->enum('type', ['wishlist', 'registry'])->default('wishlist');
            $table->string('share_token')->nullable()->unique();
            $table->date('event_date')->nullable();        // ngày sự kiện (registry)
            $table->text('description')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'type']);
        });

        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wishlist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity_wanted')->default(1);
            $table->unsignedInteger('purchased_qty')->default(0);   // đã được tặng (registry)
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['wishlist_id', 'product_id', 'product_variant_id'], 'wishlist_item_unique');
        });

        // Blog (chuẩn SEO)
        Schema::create('blog_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // tác giả
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->nullable();
            $table->string('cover_image')->nullable();
            // SEO
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->json('tags')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('view_count')->default(0);
            $table->timestamps();
            $table->index(['is_published', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
        Schema::dropIfExists('blog_categories');
        Schema::dropIfExists('wishlist_items');
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('baby_profiles');
        Schema::dropIfExists('size_guides');
    }
};
