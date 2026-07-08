<?php

namespace Tests\Feature;

use App\Models\BabyProfile;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeGuide;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2Test extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin', 'email' => 'a@a.vn', 'password' => bcrypt('x'), 'is_admin' => true,
        ]);
    }

    private function customer(): User
    {
        return User::create([
            'name' => 'Khach', 'email' => 'k@k.vn', 'password' => bcrypt('x'), 'is_admin' => false,
        ]);
    }

    private function sampleProduct(): Product
    {
        $cat = Category::create(['name' => 'Áo', 'slug' => 'ao']);

        return Product::create([
            'category_id' => $cat->id, 'name' => 'Áo bé', 'slug' => 'ao-be',
            'price' => 100000, 'gender' => 'girl', 'age_group' => '3-12m', 'is_active' => true,
        ]);
    }

    public function test_storefront_public_pages_render(): void
    {
        SizeGuide::create([
            'title' => 'Size áo', 'slug' => 'size-ao', 'gender' => 'unisex',
            'rows' => [['size' => 'S', 'age' => '0-3m', 'height' => '50', 'weight' => '4']],
        ]);
        $cat = BlogCategory::create(['name' => 'Dinh dưỡng', 'slug' => 'dinh-duong']);
        $post = BlogPost::create([
            'blog_category_id' => $cat->id, 'title' => 'Bài 1', 'slug' => 'bai-1',
            'excerpt' => 'x', 'body' => '<p>x</p>', 'is_published' => true, 'published_at' => now(),
        ]);

        $this->get('/huong-dan-chon-size')->assertOk();
        $this->get('/blog')->assertOk();
        $this->get('/blog/'.$post->slug)->assertOk();
    }

    public function test_registry_public_page_renders(): void
    {
        $user = $this->customer();
        $product = $this->sampleProduct();
        $registry = Wishlist::create(['user_id' => $user->id, 'name' => 'Reg', 'type' => 'registry']);
        $registry->items()->create(['product_id' => $product->id, 'quantity_wanted' => 2]);

        $this->get('/registry/'.$registry->fresh()->share_token)->assertOk();
    }

    public function test_wishlist_toggle_and_baby_recommendations(): void
    {
        $user = $this->customer();
        $product = $this->sampleProduct();

        $this->actingAs($user)
            ->postJson('/yeu-thich/toggle', ['product_id' => $product->id])
            ->assertOk()->assertJson(['active' => true, 'count' => 1]);

        $this->actingAs($user)
            ->postJson('/yeu-thich/toggle', ['product_id' => $product->id])
            ->assertOk()->assertJson(['active' => false, 'count' => 0]);

        $baby = BabyProfile::create([
            'user_id' => $user->id, 'name' => 'Bé', 'gender' => 'girl', 'birthday' => now()->subMonths(8),
        ]);
        $this->actingAs($user)->get('/tai-khoan/be-cua-toi')->assertOk();
        $this->actingAs($user)->get("/tai-khoan/be-cua-toi/{$baby->id}/goi-y")->assertOk();
        $this->actingAs($user)->get('/tai-khoan/yeu-thich')->assertOk();
    }

    public function test_filament_admin_pages_render(): void
    {
        $admin = $this->admin();
        BlogCategory::create(['name' => 'Cat', 'slug' => 'cat']);

        $this->actingAs($admin)->get('/admin/blog-posts')->assertOk();
        $this->actingAs($admin)->get('/admin/blog-posts/create')->assertOk();
        $this->actingAs($admin)->get('/admin/blog-categories')->assertOk();
        $this->actingAs($admin)->get('/admin/blog-categories/create')->assertOk();
        $this->actingAs($admin)->get('/admin/size-guides')->assertOk();
        $this->actingAs($admin)->get('/admin/size-guides/create')->assertOk();
    }
}
