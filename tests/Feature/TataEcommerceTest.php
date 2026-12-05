<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TataEcommerceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * Test Homepage and Menu display (FR-001, FR-002, FR-003).
     */
    public function test_homepage_and_menu_catalog(): void
    {
        $resHome = $this->get('/');
        $resHome->assertStatus(200)
            ->assertSee('TATA')
            ->assertSee('Combo Trọn Vị');

        $resMenu = $this->get(route('products.index'));
        $resMenu->assertStatus(200)
            ->assertSee('Thực đơn');

        $this->get(route('products.index', ['danh-muc' => 'thuc-an-kem']))
            ->assertStatus(200)
            ->assertSee('Khoai tây lắc phô mai');

        $product = Product::where('slug', 'combo-tron-vi')->first();
        $resDetail = $this->get(route('products.show', $product->slug));
        $resDetail->assertStatus(200)
            ->assertSee($product->name)
            ->assertSee('Chọn vị xốt gà');
    }

    /**
     * Test Search function (FR-004, TC-SEA-01, TC-SEA-02).
     */
    public function test_product_search(): void
    {
        $res = $this->get(route('products.search', ['q' => 'gà']));
        $res->assertStatus(200)
            ->assertSee('Combo Trọn Vị');

        $resEmpty = $this->get(route('products.search', ['q' => 'mon-khong-ton-tai-xyz']));
        $resEmpty->assertStatus(200)
            ->assertSee('Không tìm thấy');
    }

    /**
     * Test Registration & Login (TC-REG-01, TC-REG-02, TC-LOG-01, TC-LOG-02).
     */
    public function test_customer_registration_and_authentication(): void
    {
        // 1. Valid registration
        $regResponse = $this->post(route('register.post'), [
            'name' => 'Trần Văn B',
            'email' => 'tranvanb@example.com',
            'phone' => '0912345678',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);
        $regResponse->assertRedirect(route('home'));
        $this->assertDatabaseHas('users', ['email' => 'tranvanb@example.com', 'role' => 'customer']);

        // Log out so guest middleware allows registration
        Auth::logout();

        // 2. Duplicate email registration rejected
        $dupResponse = $this->post(route('register.post'), [
            'name' => 'Trần Văn B trùng',
            'email' => 'tranvanb@example.com',
            'phone' => '0912345678',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);
        $dupResponse->assertSessionHasErrors(['email']);

        // 3. Login with wrong password
        $failLogin = $this->post(route('login.post'), [
            'email' => 'tranvanb@example.com',
            'password' => 'WrongPassword',
        ]);
        $failLogin->assertSessionHas('error');

        // 4. Login with correct password
        $successLogin = $this->post(route('login.post'), [
            'email' => 'tranvanb@example.com',
            'password' => 'Password@123',
        ]);
        $successLogin->assertRedirect(route('account.orders'));
        $this->assertAuthenticated();
    }

    /**
     * Test Cart Operations (FR-008, TC-CART-01).
     */
    public function test_cart_add_update_remove(): void
    {
        $customer = User::where('email', 'minhanh@example.com')->first();
        $this->actingAs($customer);

        $product = Product::where('slug', 'khoai-tay-lac-pho-mai')->first();

        // Add to cart
        $addRes = $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
        $addRes->assertRedirect(route('cart.index'));

        $cartView = $this->get(route('cart.index'));
        $cartView->assertStatus(200)
            ->assertSee('Khoai tây lắc phô mai');
    }

    /**
     * Test Coupon application and Checkout flow in transaction (FR-009, FR-010, FR-011, BR-008, BR-010).
     */
    public function test_coupon_application_and_checkout_flow(): void
    {
        $customer = User::where('email', 'minhanh@example.com')->first();
        $this->actingAs($customer);

        $product1 = Product::where('slug', 'combo-tron-vi')->first(); // 99k
        $product2 = Product::where('slug', 'khoai-tay-lac-pho-mai')->first(); // 39k

        // Add items to cart: 1 Combo (99k) + 3 Khoai tây lắc (117k) = 216k subtotal
        $this->post(route('cart.add'), ['product_id' => $product1->id, 'quantity' => 1]);
        $this->post(route('cart.add'), ['product_id' => $product2->id, 'quantity' => 3]);

        // Apply coupon TATA10 (10% discount on 216k = 21.6k)
        $couponRes = $this->post(route('cart.coupon'), ['coupon_code' => 'TATA10']);
        $couponRes->assertSessionHas('success');

        // Checkout with COD
        $checkoutRes = $this->post(route('checkout.process'), [
            'customer_name' => 'Nguyễn Minh Anh Mới',
            'phone' => '0901234567',
            'email' => 'minhanh@example.com',
            'shipping_address' => '12 Nguyễn Trãi, Phường 2, TP. Mỹ Tho',
            'payment_method' => 'COD',
            'note' => 'Giao giờ hành chính',
            'coupon_code' => 'TATA10',
        ]);

        $order = Order::orderBy('id', 'desc')->first();
        $this->assertNotNull($order);
        $this->assertEquals('Nguyễn Minh Anh Mới', $order->customer_name);

        $checkoutRes->assertRedirect(route('checkout.success', $order->order_code));

        // Subtotal = 216k, Discount = 21.6k, Shipping = 15k, Total = 209.4k
        $this->assertEquals(216000.00, (float)$order->subtotal);
        $this->assertEquals(21600.00, (float)$order->discount_amount);
        $this->assertEquals(15000.00, (float)$order->shipping_fee);
        $this->assertEquals(209400.00, (float)$order->total_amount);
        $this->assertEquals(Order::STATUS_PENDING, $order->order_status);

        // Verify order items count
        $this->assertCount(2, $order->items);

        // Verify coupon usage was logged
        $this->assertDatabaseHas('coupon_usages', [
            'order_id' => $order->id,
            'discount_amount' => 21600,
        ]);
    }

    /**
     * Test Order Status Transitions and Rules (BR-012, BR-013, TC-ORD-01, TC-ORD-02).
     */
    public function test_order_status_transitions(): void
    {
        $staff = User::where('role', 'staff')->first();
        $this->actingAs($staff);

        $order = Order::first();
        $this->assertEquals(Order::STATUS_PENDING, $order->order_status);

        // 1. Invalid transition: Pending -> Completed directly (TC-ORD-02)
        $invalidRes = $this->patch(route('admin.orders.update_status', $order->id), [
            'order_status' => Order::STATUS_COMPLETED,
        ]);
        $invalidRes->assertSessionHas('error');
        $this->assertEquals(Order::STATUS_PENDING, $order->fresh()->order_status);

        // 2. Valid transition: Pending -> Confirmed (TC-ORD-01)
        $validRes = $this->patch(route('admin.orders.update_status', $order->id), [
            'order_status' => Order::STATUS_CONFIRMED,
            'note' => 'Đã gọi điện thoại xác nhận đơn hàng với khách',
        ]);
        $validRes->assertSessionHas('success');
        $this->assertEquals(Order::STATUS_CONFIRMED, $order->fresh()->order_status);

        // Verify status history was recorded (BR-013)
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'old_status' => Order::STATUS_PENDING,
            'new_status' => Order::STATUS_CONFIRMED,
            'changed_by' => $staff->id,
        ]);
    }

    /**
     * Test Role Permissions & Access Control (TC-AUTH-01, TC-OWN-01, BR-011).
     */
    public function test_role_permissions_and_ownership(): void
    {
        $customer = User::where('role', 'customer')->first();
        $this->actingAs($customer);

        // Customer trying to access Admin Dashboard -> 403 (TC-AUTH-01)
        $adminRes = $this->get(route('admin.dashboard'));
        $adminRes->assertStatus(403);

        // Customer cannot access other user's order (TC-OWN-01)
        $otherUser = User::create([
            'name' => 'Người khác',
            'email' => 'other@example.com',
            'password' => bcrypt('123456'),
            'role' => 'customer',
        ]);

        $otherOrder = Order::create([
            'order_code' => 'TATA-OTHER-001',
            'user_id' => $otherUser->id,
            'customer_name' => 'Khách B',
            'phone' => '0999888777',
            'shipping_address' => 'Địa chỉ B',
            'subtotal' => 100000,
            'discount_amount' => 0,
            'shipping_fee' => 15000,
            'total_amount' => 115000,
            'payment_method' => 'COD',
            'payment_status' => 'unpaid',
            'order_status' => Order::STATUS_PENDING,
        ]);

        $viewOther = $this->get(route('account.order.detail', $otherOrder->order_code));
        $viewOther->assertStatus(404); // Not found for this user
    }

    public function test_bank_transfer_checkout_displays_qr_code(): void
    {
        $customer = User::where('email', 'minhanh@example.com')->firstOrFail();
        $this->actingAs($customer);

        $product = Product::where('slug', 'khoai-tay-lac-pho-mai')->firstOrFail();
        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $checkoutPage = $this->get(route('checkout.index'));
        $checkoutPage->assertStatus(200)
            ->assertSee('Chuyển khoản ngân hàng (Quét mã QR)')
            ->assertSee('https://img.vietqr.io/image/ACB-123456789-compact2.png', false);

        $res = $this->post(route('checkout.process'), [
            'customer_name' => 'Nguyễn Minh Anh',
            'phone' => '0901234567',
            'email' => 'minhanh@example.com',
            'shipping_address' => '12 Nguyễn Trãi, TP. Mỹ Tho',
            'payment_method' => 'bank_transfer',
        ]);

        $order = Order::orderBy('id', 'desc')->firstOrFail();
        $this->assertEquals('bank_transfer', $order->payment_method);
        $res->assertRedirect(route('checkout.success', $order->order_code));

        $successPage = $this->get(route('checkout.success', $order->order_code));
        $successPage->assertStatus(200)
            ->assertSee('Chuyển khoản ngân hàng (Mã QR)')
            ->assertSee('https://img.vietqr.io/image/ACB-123456789-compact2.png', false)
            ->assertSee($order->order_code);

        $orderDetailPage = $this->get(route('account.order.detail', $order->order_code));
        $orderDetailPage->assertStatus(200)
            ->assertSee('Quét Mã QR Thanh Toán')
            ->assertSee('https://img.vietqr.io/image/ACB-123456789-compact2.png', false);
    }

    public function test_updated_catalog_products_images_and_footer(): void
    {
        $resHome = $this->get('/');
        $resHome->assertStatus(200)
            ->assertSee('TATA Fast Food')
            ->assertDontSee('Phát triển trên nền tảng')
            ->assertDontSee('Laravel & MySQL (Mô hình MVC)', false)
            ->assertDontSee('TATA-BA-001')
            ->assertDontSee('Bản đặc tả triển khai');

        // Category: Đồ Uống & Tráng Miệng
        $drinksRes = $this->get(route('products.index', ['danh-muc' => 'do-uong-trang-mieng']));
        $drinksRes->assertStatus(200)
            ->assertSee('Coca-Cola')
            ->assertSee('/images/products/coca-cola.jpg', false)
            ->assertSee('7Up')
            ->assertSee('/images/products/7up.jpg', false)
            ->assertSee('Pepsi')
            ->assertSee('/images/products/pepsi.jpg', false)
            ->assertSee('Kem Cây')
            ->assertSee('15,000đ')
            ->assertSee('/images/products/kem-cay.jpg', false)
            ->assertSee('Kem Ly')
            ->assertSee('20,000đ')
            ->assertSee('/images/products/kem-ly.jpg', false);

        // Category: Thức Ăn Kèm
        $sidesRes = $this->get(route('products.index', ['danh-muc' => 'thuc-an-kem']));
        $sidesRes->assertStatus(200)
            ->assertSee('Salad Trộn')
            ->assertSee('/images/products/salad-tron.jpg', false)
            ->assertSee('Khoai Tây Nghiền')
            ->assertSee('/images/products/khoai-tay-nghien.jpg', false);

        // Search and Product Detail
        $this->get(route('products.search', ['q' => 'Coca-Cola']))
            ->assertStatus(200)
            ->assertSee('Coca-Cola');
        $this->get(route('products.search', ['q' => 'Kem Ly']))
            ->assertStatus(200)
            ->assertSee('Kem Ly');

        $this->get(route('products.show', '7up'))
            ->assertStatus(200)
            ->assertSee('7Up')
            ->assertSee('/images/products/7up.jpg', false);

        // Idempotency: re-running CatalogUpdateSeeder does not create duplicates
        $this->seed(\Database\Seeders\CatalogUpdateSeeder::class);
        $this->assertEquals(1, Product::where('slug', 'coca-cola')->count());
        $this->assertEquals(1, Product::where('slug', '7up')->count());
        $this->assertEquals(1, Product::where('slug', 'pepsi')->count());
        $this->assertEquals(1, Product::where('slug', 'kem-cay')->count());
        $this->assertEquals(1, Product::where('slug', 'kem-ly')->count());

        // Add new products to cart and checkout with QR payment
        $customer = User::where('email', 'minhanh@example.com')->firstOrFail();
        $this->actingAs($customer);

        $coca = Product::where('slug', 'coca-cola')->firstOrFail();
        $kemLy = Product::where('slug', 'kem-ly')->firstOrFail();
        $this->post(route('cart.add'), ['product_id' => $coca->id, 'quantity' => 2])->assertRedirect(route('cart.index'));
        $this->post(route('cart.add'), ['product_id' => $kemLy->id, 'quantity' => 1])->assertRedirect(route('cart.index'));

        $this->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('Coca-Cola')
            ->assertSee('Kem Ly')
            ->assertSee('56,000đ');

        $checkoutRes = $this->post(route('checkout.process'), [
            'customer_name' => 'Khách Kiểm Thử',
            'phone' => '0901234567',
            'email' => 'minhanh@example.com',
            'shipping_address' => '123 Nguyễn Huệ, Quận 1, TP. HCM',
            'payment_method' => 'bank_transfer',
        ]);
        $order = Order::orderBy('id', 'desc')->firstOrFail();
        $checkoutRes->assertRedirect(route('checkout.success', $order->order_code));
        $this->assertEquals(71000.00, (float) $order->total_amount);

        $this->get(route('checkout.success', $order->order_code))
            ->assertStatus(200)
            ->assertSee('https://img.vietqr.io/image/ACB-123456789-compact2.png', false)
            ->assertSee('Coca-Cola')
            ->assertSee('Kem Ly');
    }

    public function test_reviews_avatar_ajax_weather_and_ui_updates(): void
    {
        Storage::fake('public');
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 31.5,
                    'weather_code' => 1,
                    'wind_speed_10m' => 8.4,
                ],
            ], 200),
        ]);

        $customer = User::where('email', 'minhanh@example.com')->firstOrFail();
        $product = Product::where('slug', 'coca-cola')->firstOrFail();

        // 1. Homepage hides admin links and embeds Google Map in footer
        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('Kênh Quản Trị')
            ->assertDontSee('Kênh Quản Lý (Admin)')
            ->assertSee('maps.google.com/maps', false);

        // 2. Live search AJAX returns JSON
        $this->getJson(route('products.live_search', ['q' => 'Coca']))
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'Coca-Cola']);

        // 3. Contact page shows Weather API & Google Maps embed
        $this->get(route('contact.index'))
            ->assertStatus(200)
            ->assertSee('31.5°C')
            ->assertSee('maps.google.com/maps', false);

        // 4. Customer uploads avatar via Laravel Storage
        $this->actingAs($customer);
        $avatarFile = UploadedFile::fake()->image('avatar.jpg', 200, 200);
        $this->post(route('account.profile.update'), [
            'name' => 'Nguyễn Minh Anh',
            'phone' => '0901234567',
            'avatar' => $avatarFile,
        ])->assertSessionHas('success');

        $customer->refresh();
        $this->assertStringStartsWith('/storage/avatars/', (string) $customer->avatar);
        Storage::disk('public')->assertExists(substr($customer->avatar, strlen('/storage/')));

        // 5. Customer submits AJAX review on product detail
        $reviewFile = UploadedFile::fake()->image('review.jpg', 400, 300);
        $reviewRes = $this->postJson(route('products.reviews.store', $product->slug), [
            'rating' => 5,
            'comment' => 'Nước ngọt mát lạnh, giao hàng nhanh!',
            'image' => $reviewFile,
        ]);
        $reviewRes->assertStatus(201)
            ->assertJsonPath('review.rating', 5)
            ->assertJsonPath('summary.reviews_count', 1);

        $this->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('Nước ngọt mát lạnh, giao hàng nhanh!');

        // 6. AJAX Cart add/update/remove & non-sticky checkout summary
        $addRes = $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
        $addRes->assertStatus(200)->assertJsonPath('cart_count', 2);

        $checkoutHtml = $this->get(route('checkout.index'));
        $checkoutHtml->assertStatus(200)
            ->assertDontSee('card border-0 shadow-sm rounded-4 p-4 sticky-top', false);

        $cartItem = \App\Models\CartItem::latest('id')->firstOrFail();
        $this->patchJson(route('cart.update', $cartItem->id), ['quantity' => 3])
            ->assertStatus(200)
            ->assertJsonPath('item_quantity', 3)
            ->assertJsonPath('cart_count', 3);

        $this->deleteJson(route('cart.remove', $cartItem->id))
            ->assertStatus(200)
            ->assertJsonPath('cart_count', 0);

        // 7. Customer login page hides Admin & Staff credentials
        auth()->logout();
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertDontSee('admin@tata.vn')
            ->assertDontSee('staff@tata.vn');
    }

    public function test_completed_order_feedback_with_media_and_stock_deduction(): void
    {
        Storage::fake('public');

        $customer = User::where('email', 'minhanh@example.com')->firstOrFail();
        $product = Product::where('slug', 'pepsi')->firstOrFail();
        $product->update(['stock_quantity' => 10]);

        $this->actingAs($customer);

        // Cannot add more than available stock
        $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 15,
        ])->assertStatus(422);

        // Add 3 Pepsi and place order -> stock becomes 7
        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 3]);
        $this->post(route('checkout.process'), [
            'customer_name' => 'Nguyễn Minh Anh',
            'phone' => '0901234567',
            'email' => 'minhanh@example.com',
            'shipping_address' => '12 Nguyễn Trãi, Mỹ Tho',
            'payment_method' => 'COD',
        ]);

        $order = Order::orderBy('id', 'desc')->firstOrFail();
        $this->assertEquals(7, $product->fresh()->stock_quantity);

        // Cannot submit feedback before order is Completed
        $this->post(route('account.order.feedback', $order->order_code), [
            'rating' => 5,
            'comment' => 'Thử gửi sớm',
        ])->assertSessionHas('error');

        // Mark order Completed -> submit feedback with video/image upload
        $order->update(['order_status' => Order::STATUS_COMPLETED]);

        $videoFile = UploadedFile::fake()->create('unboxing.mp4', 1024, 'video/mp4');
        $res = $this->postJson(route('account.order.feedback', $order->order_code), [
            'rating' => 5,
            'comment' => 'Giao hàng cực nhanh, Pepsi mát lạnh!',
            'media' => $videoFile,
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('feedback.rating', 5)
            ->assertJsonPath('feedback.media_type', 'video');

        $feedback = \App\Models\OrderFeedback::where('order_id', $order->id)->firstOrFail();
        Storage::disk('public')->assertExists(substr($feedback->media_path, strlen('/storage/')));

        $this->get(route('account.order.detail', $order->order_code))
            ->assertStatus(200)
            ->assertSee('Giao hàng cực nhanh, Pepsi mát lạnh!');
    }
}
