<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Users
        $admin = User::firstOrCreate(
            ['email' => 'admin@tata.vn'],
            [
                'name' => 'Quản trị viên TATA',
                'phone' => '0901112233',
                'password' => Hash::make('Tata@12345'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        $staff = User::firstOrCreate(
            ['email' => 'staff@tata.vn'],
            [
                'name' => 'Nhân viên xử lý đơn',
                'phone' => '0902223344',
                'password' => Hash::make('Tata@12345'),
                'role' => 'staff',
                'status' => 'active',
            ]
        );

        $customer = User::firstOrCreate(
            ['email' => 'minhanh@example.com'],
            [
                'name' => 'Nguyễn Minh Anh',
                'phone' => '0901234567',
                'password' => Hash::make('Tata@12345'),
                'role' => 'customer',
                'status' => 'active',
            ]
        );

        // 2. Categories
        $categoriesData = [
            ['name' => 'Combo Tiết Kiệm', 'slug' => 'combo', 'description' => 'Các gói combo gà rán, nước và thức ăn kèm giá ưu đãi.', 'sort_order' => 1],
            ['name' => 'Chicken', 'slug' => 'ga-ran', 'description' => 'Gà rán đậm vị giòn tan nóng hổi, gà popcorn và gà nguyên con.', 'sort_order' => 2],
            ['name' => 'Burger & Cơm', 'slug' => 'burger-com', 'description' => 'Cơm gà phủ xốt thơm ngon và burger kẹp giòn béo.', 'sort_order' => 3],
            ['name' => 'Thức Ăn Kèm', 'slug' => 'thuc-an-kem', 'description' => 'Khoai tây chiên, khoai tây lắc, mì ý, salad và khoai tây nghiền.', 'sort_order' => 4],
            ['name' => 'Đồ Uống & Tráng Miệng', 'slug' => 'do-uong-trang-mieng', 'description' => 'Các loại nước ngọt mát lạnh và món tráng miệng giải nhiệt.', 'sort_order' => 5],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = Category::updateOrCreate(['slug' => $cat['slug']], $cat);
        }

        // 3. Products
        $p1 = Product::firstOrCreate(
            ['slug' => 'combo-tron-vi'],
            [
                'category_id' => $categories['combo']->id,
                'name' => 'Combo Trọn Vị',
                'description' => '1 Miếng gà giòn rụm phủ xốt, 1 phần khoai tây lắc phô mai giòn thơm, 1 ly nước ngọt tự chọn mát lạnh.',
                'price' => 99000,
                'sale_price' => null,
                'image' => '/images/products/combo-tron-vi.jpg',
                'status' => 'active',
                'is_featured' => true,
            ]
        );

        $opt1 = ProductOption::firstOrCreate(['product_id' => $p1->id, 'name' => 'Chọn vị xốt gà'], ['is_required' => true]);
        ProductOptionValue::firstOrCreate(['product_option_id' => $opt1->id, 'value' => 'Xốt phô mai cay'], ['extra_price' => 0]);
        ProductOptionValue::firstOrCreate(['product_option_id' => $opt1->id, 'value' => 'Xốt tỏi cay ngọt'], ['extra_price' => 0]);
        ProductOptionValue::firstOrCreate(['product_option_id' => $opt1->id, 'value' => 'Xốt tiêu đen'], ['extra_price' => 5000]);

        $opt2 = ProductOption::firstOrCreate(['product_id' => $p1->id, 'name' => 'Chọn đồ uống'], ['is_required' => true]);
        ProductOptionValue::firstOrCreate(['product_option_id' => $opt2->id, 'value' => 'Coca-Cola Zero'], ['extra_price' => 0]);
        ProductOptionValue::firstOrCreate(['product_option_id' => $opt2->id, 'value' => 'Sprite'], ['extra_price' => 0]);
        ProductOptionValue::firstOrCreate(['product_option_id' => $opt2->id, 'value' => 'Trà đào hạt chia'], ['extra_price' => 10000]);

        $p2 = Product::firstOrCreate(
            ['slug' => 'combo-4-mieng-ga'],
            [
                'category_id' => $categories['combo']->id,
                'name' => 'Combo 4 Miếng Gà',
                'description' => '4 Miếng gà rán nóng hổi thơm phức, 2 phần khoai tây chiên giòn và 2 ly nước ngọt thanh mát.',
                'price' => 165000,
                'sale_price' => 145000,
                'image' => '/images/products/combo-4-mieng-ga.jpg',
                'status' => 'active',
                'is_featured' => true,
            ]
        );

        $optG4 = ProductOption::firstOrCreate(['product_id' => $p2->id, 'name' => 'Phần thịt gà ưu tiên'], ['is_required' => false]);
        ProductOptionValue::firstOrCreate(['product_option_id' => $optG4->id, 'value' => 'Đùi & Cánh'], ['extra_price' => 0]);
        ProductOptionValue::firstOrCreate(['product_option_id' => $optG4->id, 'value' => 'Má đùi giòn mềm'], ['extra_price' => 0]);

        $p3 = Product::firstOrCreate(
            ['slug' => 'khoai-tay-lac-pho-mai'],
            [
                'category_id' => $categories['thuc-an-kem']->id,
                'name' => 'Khoai tây lắc phô mai',
                'description' => 'Khoai tây cọng chiên vàng ruộm lắc cùng bột phô mai béo ngậy đặc biệt của TATA.',
                'price' => 39000,
                'sale_price' => null,
                'image' => 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=600&auto=format&fit=crop&q=80',
                'status' => 'active',
                'is_featured' => true,
            ]
        );

        $p4 = Product::firstOrCreate(
            ['slug' => 'nuoc-suoi-tinh-khiet'],
            [
                'category_id' => $categories['do-uong-trang-mieng']->id,
                'name' => 'Nước suối tinh khiết',
                'description' => 'Chai nước khoáng tinh khiết 500ml ướp lạnh.',
                'price' => 15000,
                'sale_price' => null,
                'image' => 'https://images.unsplash.com/photo-1523362628745-0c100150b504?w=600&auto=format&fit=crop&q=80',
                'status' => 'active',
                'is_featured' => false,
            ]
        );

        $p5 = Product::firstOrCreate(
            ['slug' => 'ga-gion-cay-1-mieng'],
            [
                'category_id' => $categories['ga-ran']->id,
                'name' => 'Gà Giòn Cay (1 Miếng)',
                'description' => 'Miếng gà rán truyền thống lớp vỏ vàng giòn rụm, thịt bên trong mềm mọng ngập sốt ớt cay tê lưỡi.',
                'price' => 35000,
                'sale_price' => null,
                'image' => '/images/products/ga-gion-cay-1-mieng.jpg',
                'status' => 'active',
                'is_featured' => true,
            ]
        );

        $p6 = Product::firstOrCreate(
            ['slug' => 'com-ga-ran-phu-xot'],
            [
                'category_id' => $categories['burger-com']->id,
                'name' => 'Cơm Gà Rán Phủ Xốt',
                'description' => 'Cơm dẻo hạt thơm nức ăn kèm đùi gà chiên giòn rưới xốt cay ngọt đậm đà và rau củ tươi.',
                'price' => 55000,
                'sale_price' => null,
                'image' => '/images/products/com-ga-ran-phu-xot.jpg',
                'status' => 'active',
                'is_featured' => true,
            ]
        );

        $p7 = Product::firstOrCreate(
            ['slug' => 'burger-ga-pho-mai'],
            [
                'category_id' => $categories['burger-com']->id,
                'name' => 'Burger Gà Phô Mai',
                'description' => 'Bánh mì mè nướng thơm mềm kẹp đùi gà chiên xù, lát phô mai cheddar tan chảy và xốt mayonnaise cay.',
                'price' => 49000,
                'sale_price' => null,
                'image' => '/images/products/burger-ga-pho-mai.jpg',
                'status' => 'active',
                'is_featured' => true,
            ]
        );

        $drinkOption = [
            'name' => 'Chọn đồ uống',
            'is_required' => true,
            'values' => ['Pepsi', 'Coca', '7Up'],
        ];

        $additionalProducts = [
            // Chicken (ga-ran)
            [
                'category' => 'ga-ran',
                'slug' => 'ga-popcorn',
                'name' => 'Gà Popcorn',
                'description' => 'Những viên thịt gà không xương chiên giòn rụm, thơm ngon vừa miệng.',
                'price' => 45000,
                'sale_price' => null,
                'image' => '/images/products/ga-popcorn.jpg',
                'is_featured' => false,
            ],
            [
                'category' => 'ga-ran',
                'slug' => 'ga-nguyen-con',
                'name' => 'Gà Nguyên Con',
                'description' => '1 Con gà nguyên con chiên giòn vàng ươm, lớp vỏ giòn tan, thịt bên trong mềm ngọt.',
                'price' => 199000,
                'sale_price' => null,
                'image' => '/images/products/ga-nguyen-con.jpg',
                'is_featured' => true,
            ],
            [
                'category' => 'ga-ran',
                'slug' => '1-ga-va-1-nuoc',
                'name' => '1 Gà và 1 Nước',
                'description' => '1 Miếng gà rán giòn rụm nóng hổi kèm 1 ly nước ngọt giải nhiệt tự chọn.',
                'price' => 49000,
                'sale_price' => null,
                'image' => '/images/products/1-ga-va-1-nuoc.jpg',
                'is_featured' => false,
                'options' => [$drinkOption],
            ],
            [
                'category' => 'ga-ran',
                'slug' => '1-mi-y-va-1-ga',
                'name' => '1 Mì Ý và 1 Gà',
                'description' => '1 Phần mì ý xốt bò bằm thơm lừng kết hợp cùng 1 miếng gà rán giòn tan.',
                'price' => 69000,
                'sale_price' => null,
                'image' => '/images/products/1-mi-y-va-1-ga.jpg',
                'is_featured' => false,
            ],

            // Combo Tiết Kiệm (combo)
            [
                'category' => 'combo',
                'slug' => 'combo-cap-doi-hop-y',
                'name' => 'Combo Cặp Đôi Hợp Ý',
                'description' => '2 Miếng gà rán giòn rụm, 2 phần mì ý xốt bò bằm đậm đà và 2 ly nước ngọt mát lạnh.',
                'price' => 159000,
                'sale_price' => 139000,
                'image' => '/images/products/combo-cap-doi-hop-y.jpg',
                'is_featured' => true,
                'options' => [$drinkOption],
            ],
            [
                'category' => 'combo',
                'slug' => 'combo-solo',
                'name' => 'Combo Solo',
                'description' => '1 Phần khoai tây chiên giòn thơm, 1 hamburger kẹp đầy đặn và 1 ly nước ngọt mát lạnh.',
                'price' => 79000,
                'sale_price' => null,
                'image' => '/images/products/combo-solo.jpg',
                'is_featured' => false,
                'options' => [$drinkOption],
            ],
            [
                'category' => 'combo',
                'slug' => 'combo-tam-ga-dai-chien',
                'name' => 'Combo Tam Gà Đại Chiến',
                'description' => '3 Miếng gà rán giòn tan nóng hổi kèm 1 phần khoai tây chiên vàng giòn.',
                'price' => 119000,
                'sale_price' => null,
                'image' => '/images/products/combo-tam-ga-dai-chien.jpg',
                'is_featured' => false,
            ],
            [
                'category' => 'combo',
                'slug' => 'combo-no-ne',
                'name' => 'Combo No Nê',
                'description' => '1 Con gà nguyên con giòn thơm, 3 hamburger đầy đặn và 2 phần mì ý xốt đậm vị cho cả nhóm.',
                'price' => 349000,
                'sale_price' => 319000,
                'image' => '/images/products/combo-no-ne.jpg',
                'is_featured' => true,
            ],

            // Thức Ăn Kèm (thuc-an-kem)
            [
                'category' => 'thuc-an-kem',
                'slug' => 'mi-y',
                'name' => 'Mì Ý',
                'description' => 'Mì Ý sợi dai mềm quyện cùng xốt cà chua thịt bằm đậm đà và phô mai thơm béo.',
                'price' => 42000,
                'sale_price' => null,
                'image' => '/images/products/mi-y.jpg',
                'is_featured' => false,
            ],
            [
                'category' => 'thuc-an-kem',
                'slug' => 'khoai-tay-nghien',
                'name' => 'Khoai Tây Nghiền',
                'description' => 'Khoai tây nghiền mịn màng béo ngậy phủ nước xốt thịt nướng đậm đà.',
                'price' => 29000,
                'sale_price' => null,
                'image' => '/images/products/khoai-tay-nghien.jpg',
                'is_featured' => false,
            ],
            [
                'category' => 'thuc-an-kem',
                'slug' => 'salad-tron',
                'name' => 'Salad Trộn',
                'description' => 'Rau xà lách tươi giòn, cà chua bi và bắp ngọt trộn cùng xốt mè rang thanh mát.',
                'price' => 35000,
                'sale_price' => null,
                'image' => '/images/products/salad-tron.jpg',
                'is_featured' => false,
            ],

            // Đồ Uống & Tráng Miệng (do-uong-trang-mieng)
            [
                'category' => 'do-uong-trang-mieng',
                'slug' => 'coca-cola',
                'name' => 'Coca-Cola',
                'description' => 'Lon Coca-Cola 330ml ướp lạnh sảng khoái, vị gas đậm đà giúp bữa ăn thêm trọn vị.',
                'price' => 18000,
                'sale_price' => null,
                'image' => '/images/products/coca-cola.jpg',
                'is_featured' => false,
            ],
            [
                'category' => 'do-uong-trang-mieng',
                'slug' => '7up',
                'name' => '7Up',
                'description' => 'Lon 7Up 330ml vị chanh thanh mát, ướp lạnh giải nhiệt tức thì.',
                'price' => 18000,
                'sale_price' => null,
                'image' => '/images/products/7up.jpg',
                'is_featured' => false,
            ],
            [
                'category' => 'do-uong-trang-mieng',
                'slug' => 'pepsi',
                'name' => 'Pepsi',
                'description' => 'Lon Pepsi 330ml ướp lạnh mát lạnh, sảng khoái cực đã cùng gà rán TATA.',
                'price' => 18000,
                'sale_price' => null,
                'image' => '/images/products/pepsi.jpg',
                'is_featured' => false,
            ],
            [
                'category' => 'do-uong-trang-mieng',
                'slug' => 'kem-cay',
                'name' => 'Kem Cây',
                'description' => 'Kem cây tươi mát lạnh, hương vani béo mịn kết hợp vỏ giòn thơm ngọt ngào.',
                'price' => 15000,
                'sale_price' => null,
                'image' => '/images/products/kem-cay.jpg',
                'is_featured' => false,
            ],
            [
                'category' => 'do-uong-trang-mieng',
                'slug' => 'kem-ly',
                'name' => 'Kem Ly',
                'description' => 'Kem ly sundae mát lạnh mịn mượt phủ xốt ngọt ngào hấp dẫn.',
                'price' => 20000,
                'sale_price' => null,
                'image' => '/images/products/kem-ly.jpg',
                'is_featured' => false,
            ],

            // Burger & Cơm (burger-com)
            [
                'category' => 'burger-com',
                'slug' => 'hamburger-tom-gion',
                'name' => 'Hamburger Tôm Giòn',
                'description' => 'Bánh burger mềm mịn kẹp nhân tôm chiên xù giòn rụm, rau xà lách tươi và xốt mayonnaise.',
                'price' => 52000,
                'sale_price' => null,
                'image' => '/images/products/hamburger-tom-gion.jpg',
                'is_featured' => false,
            ],
            [
                'category' => 'burger-com',
                'slug' => 'hamburger-bo',
                'name' => 'Hamburger Bò',
                'description' => 'Bánh burger nướng thơm với thịt bò băm áp chảo đậm đà, phô mai tan chảy và xốt đặc trưng.',
                'price' => 55000,
                'sale_price' => null,
                'image' => '/images/products/hamburger-bo.jpg',
                'is_featured' => false,
            ],
            [
                'category' => 'burger-com',
                'slug' => 'com-ga-ran-sot-chua-ngot',
                'name' => 'Cơm Gà Rán Sốt Chua Ngọt',
                'description' => 'Cơm trắng dẻo thơm ăn kèm gà rán giòn tan rưới xốt chua ngọt hài hòa kích thích vị giác.',
                'price' => 58000,
                'sale_price' => null,
                'image' => '/images/products/com-ga-ran-sot-chua-ngot.jpg',
                'is_featured' => false,
            ],
            [
                'category' => 'burger-com',
                'slug' => 'com-ga-ran-truyen-thong',
                'name' => 'Cơm Gà Rán Truyền Thống',
                'description' => 'Cơm dẻo nóng hổi ăn cùng miếng gà rán giòn truyền thống, đồ chua và nước xốt đậm đà.',
                'price' => 52000,
                'sale_price' => null,
                'image' => '/images/products/com-ga-ran-truyen-thong.jpg',
                'is_featured' => false,
            ],
        ];

        foreach ($additionalProducts as $item) {
            $product = Product::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $categories[$item['category']]->id,
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'sale_price' => $item['sale_price'],
                    'image' => $item['image'],
                    'status' => 'active',
                    'is_featured' => $item['is_featured'],
                ]
            );

            foreach ($item['options'] ?? [] as $optionData) {
                $option = ProductOption::firstOrCreate(
                    ['product_id' => $product->id, 'name' => $optionData['name']],
                    ['is_required' => $optionData['is_required']]
                );

                foreach ($optionData['values'] as $value) {
                    ProductOptionValue::firstOrCreate(
                        ['product_option_id' => $option->id, 'value' => $value],
                        ['extra_price' => 0]
                    );
                }
            }
        }

        // 4. Coupons
        $c1 = Coupon::firstOrCreate(
            ['code' => 'TATA10'],
            [
                'discount_type' => 'percent',
                'discount_value' => 10,
                'min_order' => 100000,
                'max_discount' => 30000,
                'usage_limit' => 500,
                'used_count' => 1,
                'status' => 'active',
            ]
        );

        Coupon::firstOrCreate(
            ['code' => 'FREESHIP'],
            [
                'discount_type' => 'fixed',
                'discount_value' => 15000,
                'min_order' => 150000,
                'max_discount' => 15000,
                'usage_limit' => 200,
                'used_count' => 0,
                'status' => 'active',
            ]
        );

        Coupon::firstOrCreate(
            ['code' => 'TATAVIP'],
            [
                'discount_type' => 'fixed',
                'discount_value' => 50000,
                'min_order' => 250000,
                'max_discount' => 50000,
                'usage_limit' => 50,
                'used_count' => 0,
                'status' => 'active',
            ]
        );

        // 5. Stores
        Store::firstOrCreate(
            ['name' => 'TATA Chi Nhánh Quận 1'],
            [
                'address' => '123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh',
                'phone' => '028 3822 9999',
                'opening_hours' => '08:00 - 22:30 hàng ngày',
                'latitude' => 10.7745000,
                'longitude' => 106.7025000,
                'status' => 'active',
            ]
        );

        Store::firstOrCreate(
            ['name' => 'TATA Chi Nhánh Quận 7'],
            [
                'address' => '456 Nguyễn Thị Thập, Phường Tân Quy, Quận 7, TP. Hồ Chí Minh',
                'phone' => '028 3775 8888',
                'opening_hours' => '09:00 - 22:00 hàng ngày',
                'latitude' => 10.7412000,
                'longitude' => 106.7088000,
                'status' => 'active',
            ]
        );

        Store::firstOrCreate(
            ['name' => 'TATA Chi Nhánh Mỹ Tho'],
            [
                'address' => '12 Nguyễn Trãi, Phường 2, TP. Mỹ Tho, Tiền Giang',
                'phone' => '0273 388 7777',
                'opening_hours' => '08:30 - 21:30 hàng ngày',
                'latitude' => 10.3548000,
                'longitude' => 106.3639000,
                'status' => 'active',
            ]
        );

        // 6. Banners
        Banner::updateOrCreate(
            ['title' => 'Chào mừng đến với TATA Fast Food - Gà rán giòn rụm'],
            [
                'image' => '/images/banners/banner-1.jpg',
                'link' => '/san-pham',
                'status' => 'active',
                'sort_order' => 1,
            ]
        );

        Banner::updateOrCreate(
            ['title' => 'Nhập TATA10 giảm ngay 10% cho đơn từ 100K'],
            [
                'image' => '/images/banners/banner-2.jpg',
                'link' => '/khuyen-mai',
                'status' => 'active',
                'sort_order' => 2,
            ]
        );

        // 7. Settings
        Setting::set('site_name', 'TATA Fast Food');
        Setting::set('hotline', '1900 1234');
        Setting::set('email', 'hotro@tata.vn');
        Setting::set('shipping_fee_default', '15000');
        Setting::set('free_shipping_threshold', '300000');
        Setting::set('allow_guest_checkout', '1');
        Setting::set('bank_code', 'ACB');
        Setting::set('bank_account_number', '123456789');
        Setting::set('bank_account_name', 'CONG TY TNHH TATA FAST FOOD');
        Setting::set('bank_account_info', "Ngân hàng TMCP Á Châu (ACB)\nSố tài khoản: 123456789\nChủ tài khoản: CÔNG TY TNHH TATA FAST FOOD\nChi nhánh: TP. Hồ Chí Minh");

        // 8. Sample Order (from BA Document Example 6.6 & 16.1)
        $sampleOrder = Order::firstOrCreate(
            ['order_code' => 'TATA-20261123-0001'],
            [
                'user_id' => $customer->id,
                'customer_name' => 'Nguyễn Minh Anh',
                'phone' => '0901234567',
                'email' => 'minhanh@example.com',
                'shipping_address' => '12 Nguyễn Trãi, Phường 2, TP. Mỹ Tho',
                'subtotal' => 216000,
                'discount_amount' => 21600,
                'shipping_fee' => 15000,
                'total_amount' => 209400,
                'coupon_id' => $c1->id,
                'payment_method' => 'COD',
                'payment_status' => 'unpaid',
                'order_status' => 'Pending',
                'note' => 'Giao hàng giờ hành chính giúp tôi.',
            ]
        );

        OrderItem::firstOrCreate(
            ['order_id' => $sampleOrder->id, 'product_name' => 'Combo Trọn Vị'],
            [
                'product_id' => $p1->id,
                'unit_price' => 99000,
                'quantity' => 1,
                'options' => [
                    ['option_name' => 'Chọn vị xốt gà', 'value_name' => 'Xốt phô mai cay', 'extra_price' => 0],
                    ['option_name' => 'Chọn đồ uống', 'value_name' => 'Coca-Cola Zero', 'extra_price' => 0],
                ],
                'line_total' => 99000,
            ]
        );

        OrderItem::firstOrCreate(
            ['order_id' => $sampleOrder->id, 'product_name' => 'Khoai tây lắc phô mai'],
            [
                'product_id' => $p3->id,
                'unit_price' => 39000,
                'quantity' => 2,
                'options' => null,
                'line_total' => 78000,
            ]
        );

        OrderItem::firstOrCreate(
            ['order_id' => $sampleOrder->id, 'product_name' => 'Nước suối tinh khiết'],
            [
                'product_id' => $p4->id,
                'unit_price' => 15000,
                'quantity' => 1,
                'options' => null,
                'line_total' => 15000,
            ]
        );

        OrderStatusHistory::firstOrCreate(
            [
                'order_id' => $sampleOrder->id,
                'old_status' => null,
                'new_status' => 'Pending',
            ],
            [
                'changed_by' => $admin->id,
                'note' => 'Khách hàng tạo đơn trực tuyến.',
                'created_at' => now(),
            ]
        );

        $this->call(CatalogUpdateSeeder::class);
    }
}
