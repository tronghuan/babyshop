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

        // ----- Danh mục đa cấp -----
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
            $root = Category::updateOrCreate(
                ['slug' => Str::slug($rootName)],
                ['name' => $rootName, 'sort_order' => $rootOrder++, 'is_active' => true]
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

                $product = Product::create([
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'supplier_id' => $suppliers->random()->id,
                    'name' => $baseName,
                    'slug' => $slug,
                    'sku' => 'SP' . str_pad((string) $counter, 5, '0', STR_PAD_LEFT),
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
