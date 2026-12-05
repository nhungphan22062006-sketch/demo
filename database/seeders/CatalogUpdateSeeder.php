<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CatalogUpdateSeeder extends Seeder
{
    /**
     * Safely sync product image updates and new beverage/dessert products without duplicating or deleting existing data.
     */
    public function run(): void
    {
        $drinksCategory = Category::firstOrCreate(
            ['slug' => 'do-uong-trang-mieng'],
            [
                'name' => 'Đồ Uống & Tráng Miệng',
                'description' => 'Các loại nước ngọt mát lạnh và món tráng miệng giải nhiệt.',
                'status' => 'active',
                'sort_order' => 5,
            ]
        );

        $sideDishesCategory = Category::firstOrCreate(
            ['slug' => 'thuc-an-kem'],
            [
                'name' => 'Thức Ăn Kèm',
                'description' => 'Khoai tây chiên, khoai tây lắc, mì ý, salad và khoai tây nghiền.',
                'status' => 'active',
                'sort_order' => 4,
            ]
        );

        // Update images for existing side dishes
        Product::where('slug', 'khoai-tay-nghien')->update([
            'category_id' => $sideDishesCategory->id,
            'image' => '/images/products/khoai-tay-nghien.jpg',
        ]);

        Product::where('slug', 'salad-tron')->update([
            'category_id' => $sideDishesCategory->id,
            'image' => '/images/products/salad-tron.jpg',
        ]);

        // Hide legacy bundled products without deleting historical records
        Product::whereIn('slug', ['nuoc-ngot', 'kem'])->update([
            'status' => 'inactive',
        ]);

        // Upsert individual soft drinks and ice cream products
        $newProducts = [
            [
                'slug' => 'coca-cola',
                'name' => 'Coca-Cola',
                'description' => 'Lon Coca-Cola 330ml ướp lạnh sảng khoái, vị gas đậm đà giúp bữa ăn thêm trọn vị.',
                'price' => 18000,
                'image' => '/images/products/coca-cola.jpg',
            ],
            [
                'slug' => '7up',
                'name' => '7Up',
                'description' => 'Lon 7Up 330ml vị chanh thanh mát, ướp lạnh giải nhiệt tức thì.',
                'price' => 18000,
                'image' => '/images/products/7up.jpg',
            ],
            [
                'slug' => 'pepsi',
                'name' => 'Pepsi',
                'description' => 'Lon Pepsi 330ml ướp lạnh mát lạnh, sảng khoái cực đã cùng gà rán TATA.',
                'price' => 18000,
                'image' => '/images/products/pepsi.jpg',
            ],
            [
                'slug' => 'kem-cay',
                'name' => 'Kem Cây',
                'description' => 'Kem cây tươi mát lạnh, hương vani béo mịn kết hợp vỏ giòn thơm ngọt ngào.',
                'price' => 15000,
                'image' => '/images/products/kem-cay.jpg',
            ],
            [
                'slug' => 'kem-ly',
                'name' => 'Kem Ly',
                'description' => 'Kem ly sundae mát lạnh mịn mượt phủ xốt ngọt ngào hấp dẫn.',
                'price' => 20000,
                'image' => '/images/products/kem-ly.jpg',
            ],
        ];

        foreach ($newProducts as $item) {
            Product::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $drinksCategory->id,
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'sale_price' => null,
                    'image' => $item['image'],
                    'status' => 'active',
                    'is_featured' => false,
                ]
            );
        }
    }
}
