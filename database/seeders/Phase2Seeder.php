<?php

namespace Database\Seeders;

use App\Models\BabyProfile;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Product;
use App\Models\SizeGuide;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Phase2Seeder extends Seeder
{
    public function run(): void
    {
        $this->seedSizeGuides();
        $this->seedBlog();
        $this->seedCustomerData();
    }

    private function seedSizeGuides(): void
    {
        $guides = [
            [
                'title' => 'Bảng size quần áo bé trai',
                'gender' => 'boy',
                'description' => 'Chọn size theo chiều cao và cân nặng của bé để trang phục vừa vặn, thoải mái.',
                'rows' => [
                    ['size' => 'NB', 'age' => '0-1 tháng', 'height' => '50-55 cm', 'weight' => '3-4 kg'],
                    ['size' => 'S',  'age' => '1-3 tháng', 'height' => '56-62 cm', 'weight' => '4-6 kg'],
                    ['size' => 'M',  'age' => '3-6 tháng', 'height' => '63-68 cm', 'weight' => '6-8 kg'],
                    ['size' => 'L',  'age' => '6-12 tháng', 'height' => '69-75 cm', 'weight' => '8-10 kg'],
                    ['size' => 'XL', 'age' => '1-2 tuổi', 'height' => '76-88 cm', 'weight' => '10-13 kg'],
                ],
            ],
            [
                'title' => 'Bảng size quần áo bé gái',
                'gender' => 'girl',
                'description' => 'Bảng size tham khảo cho các bé gái theo từng giai đoạn phát triển.',
                'rows' => [
                    ['size' => 'NB', 'age' => '0-1 tháng', 'height' => '50-55 cm', 'weight' => '3-4 kg'],
                    ['size' => 'S',  'age' => '1-3 tháng', 'height' => '56-62 cm', 'weight' => '4-6 kg'],
                    ['size' => 'M',  'age' => '3-6 tháng', 'height' => '63-68 cm', 'weight' => '6-8 kg'],
                    ['size' => 'L',  'age' => '6-12 tháng', 'height' => '69-75 cm', 'weight' => '8-10 kg'],
                    ['size' => 'XL', 'age' => '1-2 tuổi', 'height' => '76-88 cm', 'weight' => '10-13 kg'],
                ],
            ],
            [
                'title' => 'Bảng size giày dép cho bé',
                'gender' => 'unisex',
                'description' => 'Đo chiều dài bàn chân bé (cm) rồi đối chiếu với bảng dưới đây.',
                'rows' => [
                    ['size' => '16', 'age' => '0-6 tháng', 'height' => 'Dài chân 9,5 cm', 'weight' => '—'],
                    ['size' => '18', 'age' => '6-12 tháng', 'height' => 'Dài chân 11 cm', 'weight' => '—'],
                    ['size' => '20', 'age' => '1-1,5 tuổi', 'height' => 'Dài chân 12 cm', 'weight' => '—'],
                    ['size' => '22', 'age' => '1,5-2 tuổi', 'height' => 'Dài chân 13 cm', 'weight' => '—'],
                    ['size' => '24', 'age' => '2-3 tuổi', 'height' => 'Dài chân 14,5 cm', 'weight' => '—'],
                ],
            ],
        ];

        foreach ($guides as $i => $g) {
            SizeGuide::updateOrCreate(
                ['slug' => Str::slug($g['title'])],
                [...$g, 'sort_order' => $i, 'is_active' => true],
            );
        }
    }

    private function seedBlog(): void
    {
        $author = User::where('is_admin', true)->first();

        $categories = [
            'Dinh dưỡng' => 'Chế độ ăn, sữa và dinh dưỡng cho bé qua từng giai đoạn.',
            'Chăm sóc bé' => 'Kinh nghiệm chăm sóc giấc ngủ, da và sức khỏe của bé.',
            'Mẹo cho mẹ' => 'Những mẹo nhỏ giúp mẹ nhàn hơn khi chăm con.',
        ];

        $catModels = [];
        $sort = 0;
        foreach ($categories as $name => $desc) {
            $catModels[$name] = BlogCategory::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $desc, 'sort_order' => $sort++, 'is_active' => true],
            );
        }

        $posts = [
            ['Dinh dưỡng', '5 nhóm thực phẩm vàng cho bé ăn dặm', 'Giai đoạn ăn dặm rất quan trọng. Cùng điểm qua 5 nhóm thực phẩm giúp bé phát triển toàn diện.'],
            ['Dinh dưỡng', 'Cách chọn sữa công thức phù hợp với bé', 'Sữa công thức có nhiều loại. Bài viết giúp mẹ hiểu và chọn đúng loại sữa cho con.'],
            ['Chăm sóc bé', 'Bí quyết giúp bé ngủ ngon suốt đêm', 'Giấc ngủ ảnh hưởng lớn đến sự phát triển của trẻ. Đây là những mẹo giúp bé ngủ sâu giấc.'],
            ['Chăm sóc bé', 'Chăm sóc da cho trẻ sơ sinh mùa hanh khô', 'Da bé rất nhạy cảm. Cùng tìm hiểu cách giữ ẩm và bảo vệ làn da mỏng manh của con.'],
            ['Mẹo cho mẹ', 'Sắp xếp tủ đồ cho bé gọn gàng, khoa học', 'Một vài mẹo nhỏ giúp mẹ tổ chức tủ quần áo và đồ dùng của bé ngăn nắp hơn.'],
        ];

        foreach ($posts as $i => [$cat, $title, $excerpt]) {
            BlogPost::updateOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'blog_category_id' => $catModels[$cat]->id,
                    'user_id' => $author?->id,
                    'title' => $title,
                    'excerpt' => $excerpt,
                    'body' => '<p>'.$excerpt.'</p><p>Nội dung chi tiết của bài viết sẽ được biên tập viên cập nhật. '
                        .'Đây là đoạn văn mẫu minh họa cho bố cục bài blog, giúp kiểm tra khả năng hiển thị nội dung, '
                        .'khoảng cách dòng và định dạng chữ trên trang chi tiết.</p>'
                        .'<h2>Vì sao điều này quan trọng?</h2><p>Mỗi giai đoạn phát triển của bé đều có những nhu cầu riêng. '
                        .'Cha mẹ nắm được kiến thức đúng sẽ đồng hành cùng con tốt hơn.</p>',
                    'meta_description' => $excerpt,
                    'tags' => ['mẹ và bé', Str::lower($cat)],
                    'is_published' => true,
                    'published_at' => Carbon::now()->subDays(($i + 1) * 2),
                    'view_count' => random_int(20, 500),
                ],
            );
        }
    }

    private function seedCustomerData(): void
    {
        $customer = User::where('email', 'khach@babyshop.vn')->first();
        if (! $customer) {
            return;
        }

        // Hồ sơ bé
        BabyProfile::updateOrCreate(
            ['user_id' => $customer->id, 'name' => 'Bé Bơ'],
            [
                'gender' => 'girl',
                'birthday' => Carbon::now()->subMonths(8)->startOfDay(),
                'height' => 68.0,
                'weight' => 8.20,
                'note' => 'Bé thích màu hồng, hơi nhạy cảm với sữa bò.',
            ],
        );

        // Danh sách yêu thích mặc định + vài sản phẩm
        $wishlist = $customer->defaultWishlist();
        Product::inRandomOrder()->take(3)->get()->each(function (Product $p) use ($wishlist) {
            $wishlist->items()->firstOrCreate(['product_id' => $p->id, 'product_variant_id' => null]);
        });

        // Một registry mẫu (đầy tháng) có sản phẩm
        $registry = Wishlist::updateOrCreate(
            ['user_id' => $customer->id, 'type' => 'registry', 'name' => 'Quà đầy tháng bé Bơ'],
            [
                'event_date' => Carbon::now()->addWeeks(2),
                'description' => 'Cảm ơn mọi người đã yêu thương bé Bơ. Dưới đây là vài món quà bé đang cần ạ!',
            ],
        );
        Product::inRandomOrder()->take(4)->get()->each(function (Product $p) use ($registry) {
            $registry->items()->firstOrCreate(
                ['product_id' => $p->id, 'product_variant_id' => null],
                ['quantity_wanted' => random_int(1, 3)],
            );
        });
    }
}
