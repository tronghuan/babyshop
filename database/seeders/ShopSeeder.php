<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ShopSeeder extends Seeder
{
    public function run(): void
    {
        // Bỏ qua nếu đã có sản phẩm — dùng migrate:fresh --seed để seed lại từ đầu
        if (Product::exists()) {
            $this->command?->info('ShopSeeder: đã có sản phẩm trong DB, bỏ qua.');
            return;
        }

        // ----- Phương thức vận chuyển -----
        foreach ([
            ['name' => 'Giao hàng tiêu chuẩn', 'code' => 'standard', 'base_fee' => 30000, 'description' => '2-4 ngày', 'sort_order' => 1],
            ['name' => 'Giao hàng nhanh', 'code' => 'express', 'base_fee' => 50000, 'description' => '1-2 ngày', 'sort_order' => 2],
            ['name' => 'Giao trong ngày (nội thành)', 'code' => 'sameday', 'base_fee' => 70000, 'description' => 'Nội thành HN/HCM', 'sort_order' => 3],
        ] as $m) {
            ShippingMethod::updateOrCreate(['code' => $m['code']], $m);
        }

        // ----- Thương hiệu -----
        $brands = collect(['Pampers', 'Huggies', 'Bobby', 'Aptamil', 'Meiji', 'Moony', 'Comfort', 'Chicco', 'Fisher-Price', 'Nuk'])
            ->map(fn ($name) => Brand::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true]
            ));

        // ----- Nhà cung cấp -----
        $suppliers = collect([
            'Công ty TNHH Mẹ và Bé Việt', 'Nhà phân phối Bibo Mart', 'Kids Plaza Distribution',
        ])->map(fn ($name) => Supplier::updateOrCreate(['name' => $name], [
            'phone' => '028' . random_int(1000000, 9999999),
            'email' => Str::slug($name) . '@supplier.vn',
            'is_active' => true,
        ]));

        // ----- Ảnh sản phẩm theo danh mục (Unsplash CDN, hotlinkable) -----
        $categoryImages = [
            'ta-bim'         => ['1584464491033-06628f3a6b7b', '1515488042361-ee00e0ddd4e4', '1544367567-0f2fcb009e0b'],
            'khan-uot'       => ['1559757148-5c350d0d3c56', '1590534247854-e97d5e3feef6', '1617897903246-719242758050'],
            'binh-sua-num-ti'=> ['1607453998774-d533f65dac99', '1620799140408-edc6dcb6d633', '1519689680058-324335c77eba'],
            'sua-cong-thuc'  => ['1594824476967-48c8b964273f', '1476275466078-4007374efbbe', '1555252333-9f8e92e65df9'],
            'bot-an-dam'     => ['1563720360172-67b8f3dce741', '1558618666-fcd25c85cd64', '1556742049-0cfed4f6a45d'],
            'ghe-an-dam'     => ['1604480197380-cc15a5c4ddd7', '1491013516836-7db643ee125a', '1611348524140-53c9a25263d6'],
            'quan-ao-be-trai'=> ['1605559424843-9e4c228bf1c2', '1515488042361-ee00e0ddd4e4', '1584464491033-06628f3a6b7b'],
            'quan-ao-be-gai' => ['1590534247854-e97d5e3feef6', '1617897903246-719242758050', '1544367567-0f2fcb009e0b'],
            'giay-dep'       => ['1559757148-5c350d0d3c56', '1607453998774-d533f65dac99', '1620799140408-edc6dcb6d633'],
            'do-choi-giao-duc'=> ['1555252333-9f8e92e65df9', '1519689680058-324335c77eba', '1594824476967-48c8b964273f'],
            'thu-bong'       => ['1476275466078-4007374efbbe', '1563720360172-67b8f3dce741', '1558618666-fcd25c85cd64'],
            'xe-xuc-xac'     => ['1556742049-0cfed4f6a45d', '1491013516836-7db643ee125a', '1605559424843-9e4c228bf1c2'],
            'sua-tam-dau-goi'=> ['1611348524140-53c9a25263d6', '1584464491033-06628f3a6b7b', '1515488042361-ee00e0ddd4e4'],
            'kem-chong-ham'  => ['1590534247854-e97d5e3feef6', '1559757148-5c350d0d3c56', '1544367567-0f2fcb009e0b'],
            'nhiet-ke'       => ['1604480197380-cc15a5c4ddd7', '1617897903246-719242758050', '1620799140408-edc6dcb6d633'],
        ];

        // ----- Danh mục đa cấp -----
        $categoryCovers = [
            'Đồ dùng sơ sinh' => '1584464491033-06628f3a6b7b',
            'Sữa & Ăn dặm'   => '1563720360172-67b8f3dce741',
            'Thời trang bé'   => '1605559424843-9e4c228bf1c2',
            'Đồ chơi'         => '1555252333-9f8e92e65df9',
            'Chăm sóc bé'     => '1611348524140-53c9a25263d6',
        ];
        $tree = [
            'Đồ dùng sơ sinh' => ['Tã & Bỉm', 'Khăn ướt', 'Bình sữa & Núm ti'],
            'Sữa & Ăn dặm' => ['Sữa công thức', 'Bột ăn dặm', 'Ghế ăn dặm'],
            'Thời trang bé' => ['Quần áo bé trai', 'Quần áo bé gái', 'Giày dép'],
            'Đồ chơi' => ['Đồ chơi giáo dục', 'Thú bông', 'Xe & Xúc xắc'],
            'Chăm sóc bé' => ['Sữa tắm & Dầu gội', 'Kem chống hăm', 'Nhiệt kế'],
        ];

        $leafCategories = collect();
        $rootOrder = 0;
        foreach ($tree as $rootName => $children) {
            $rootImgId = $categoryCovers[$rootName] ?? null;
            $rootImg = $rootImgId ? "https://images.unsplash.com/photo-{$rootImgId}?w=600&h=400&fit=crop&auto=format" : null;
            $root = Category::updateOrCreate(
                ['slug' => Str::slug($rootName)],
                ['name' => $rootName, 'image' => $rootImg, 'sort_order' => $rootOrder++, 'is_active' => true]
            );
            $childOrder = 0;
            foreach ($children as $childName) {
                $child = Category::updateOrCreate(
                    ['slug' => Str::slug($childName)],
                    ['name' => $childName, 'parent_id' => $root->id, 'sort_order' => $childOrder++, 'is_active' => true]
                );
                $leafCategories->push($child);
            }
        }

        // ----- Sản phẩm -----
        $ageGroups = array_keys(Product::AGE_GROUPS);
        $genders = array_keys(Product::GENDERS);
        $sampleNames = [
            'Tã dán %s size M 64 miếng', 'Bỉm quần %s size L 54 miếng', 'Khăn ướt %s không mùi 100 tờ',
            'Sữa công thức %s số 1 800g', 'Bột ăn dặm %s vị rau củ', 'Bình sữa %s cổ rộng 240ml',
            'Bộ quần áo cotton %s', 'Giày tập đi %s', 'Đồ chơi xúc xắc %s', 'Thú bông %s siêu mềm',
            'Sữa tắm gội %s dịu nhẹ 500ml', 'Kem chống hăm %s 50g', 'Nhiệt kế điện tử %s',
            'Ghế ăn dặm %s gấp gọn', 'Xe đẩy %s 2 chiều',
        ];

        $counter = 0;
        foreach ($leafCategories as $category) {
            $numProducts = random_int(4, 7);
            for ($i = 0; $i < $numProducts; $i++) {
                $brand = $brands->random();
                $baseName = sprintf($sampleNames[$counter % count($sampleNames)], $brand->name);
                $counter++;
                $price = random_int(5, 80) * 10000;
                $hasSale = random_int(0, 2) === 0;
                $slug = Str::slug($baseName) . '-' . Str::lower(Str::random(4));

                $imgs = $categoryImages[$category->slug] ?? ['1515488042361-ee00e0ddd4e4'];
                $imgId = $imgs[$i % count($imgs)];
                $coverImage = "https://images.unsplash.com/photo-{$imgId}?w=400&h=400&fit=crop&auto=format";

                $product = Product::create([
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'supplier_id' => $suppliers->random()->id,
                    'name' => $baseName,
                    'slug' => $slug,
                    'sku' => 'SP' . str_pad((string) $counter, 5, '0', STR_PAD_LEFT),
                    'cover_image' => $coverImage,
                    'short_description' => 'Sản phẩm chính hãng ' . $brand->name . ', an toàn cho bé.',
                    'description' => '<p>Mô tả chi tiết cho <strong>' . e($baseName) . '</strong>. Chất liệu an toàn, đạt chuẩn kiểm định, phù hợp cho làn da nhạy cảm của bé.</p><ul><li>Thương hiệu: ' . $brand->name . '</li><li>Chính hãng, đầy đủ tem nhãn</li></ul>',
                    'price' => $price,
                    'sale_price' => $hasSale ? (int) round($price * 0.85 / 1000) * 1000 : null,
                    'gender' => $genders[array_rand($genders)],
                    'age_group' => $ageGroups[array_rand($ageGroups)],
                    'is_active' => true,
                    'is_featured' => random_int(0, 3) === 0,
                ]);

                // Biến thể: một số sản phẩm có size/màu
                if (random_int(0, 1) === 1) {
                    $options = ['S', 'M', 'L', 'XL'];
                    $chosen = array_slice($options, 0, random_int(2, 4));
                    foreach ($chosen as $j => $size) {
                        $product->variants()->create([
                            'sku' => $product->sku . '-' . $size,
                            'name' => 'Size ' . $size,
                            'options' => ['size' => $size],
                            'stock' => random_int(0, 50),
                            'low_stock_threshold' => 5,
                            'weight' => random_int(200, 1500),
                            'is_active' => true,
                        ]);
                    }
                } else {
                    // 1 biến thể mặc định để quản lý tồn kho
                    $product->variants()->create([
                        'sku' => $product->sku . '-DEFAULT',
                        'name' => 'Mặc định',
                        'stock' => random_int(0, 80),
                        'low_stock_threshold' => 5,
                        'weight' => random_int(200, 1500),
                        'is_active' => true,
                    ]);
                }
            }
        }

        $this->command?->info("Đã tạo {$counter} sản phẩm mẫu trên " . $leafCategories->count() . ' danh mục.');
    }
}
