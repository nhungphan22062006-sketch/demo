<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Order;
use App\Models\OrderFeedback;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminChannelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_is_redirected_to_admin_login_portal(): void
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('admin.login'));

        $loginPage = $this->get(route('admin.login'));
        $loginPage->assertStatus(200)
            ->assertSee('Kênh Quản Lý TATA Admin');
    }

    public function test_admin_portal_login_blocks_customers_and_allows_admin_and_staff(): void
    {
        $customerLogin = $this->post(route('admin.login.post'), [
            'email' => 'minhanh@example.com',
            'password' => 'Tata@12345',
        ]);
        $customerLogin->assertSessionHas('error');
        $this->assertGuest();

        $adminLogin = $this->post(route('admin.login.post'), [
            'email' => 'admin@tata.vn',
            'password' => 'Tata@12345',
        ]);
        $adminLogin->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_staff_permissions_vs_admin_only_routes(): void
    {
        $staff = User::where('role', 'staff')->firstOrFail();
        $this->actingAs($staff);

        $this->get(route('admin.dashboard'))->assertStatus(200);
        $this->get(route('admin.orders.index'))->assertStatus(200);
        $this->get(route('admin.banners.index'))->assertStatus(200);
        $this->get(route('admin.stores.index'))->assertStatus(200);
        $this->get(route('admin.contacts.index'))->assertStatus(200);

        $this->get(route('admin.customers.index'))->assertStatus(403);
        $this->get(route('admin.staff.index'))->assertStatus(403);
        $this->get(route('admin.settings.index'))->assertStatus(403);
    }

    public function test_admin_can_manage_banners_and_stores(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // Create Banner
        $bannerRes = $this->post(route('admin.banners.store'), [
            'title' => 'Banner Khuyến Mãi Mới',
            'image' => '/images/banners/banner-1.jpg',
            'link' => '/san-pham',
            'status' => 'active',
            'sort_order' => 5,
        ]);
        $bannerRes->assertRedirect(route('admin.banners.index'));
        $banner = Banner::where('title', 'Banner Khuyến Mãi Mới')->firstOrFail();

        $this->patch(route('admin.banners.toggle', $banner->id))->assertRedirect();
        $this->assertEquals('inactive', $banner->fresh()->status);

        // Create & Update Store
        $storeRes = $this->post(route('admin.stores.store'), [
            'name' => 'TATA Chi Nhánh Bình Thạnh',
            'address' => '99 Điện Biên Phủ, Bình Thạnh, TP. HCM',
            'phone' => '028 3512 9999',
            'opening_hours' => '08:00 - 22:00',
            'status' => 'active',
        ]);
        $storeRes->assertRedirect(route('admin.stores.index'));

        $store = Store::where('name', 'TATA Chi Nhánh Bình Thạnh')->firstOrFail();
        $this->put(route('admin.stores.update', $store->id), [
            'name' => 'TATA Chi Nhánh Bình Thạnh (Mới)',
            'address' => '99 Điện Biên Phủ, Bình Thạnh, TP. HCM',
            'phone' => '028 3512 9999',
            'opening_hours' => '08:00 - 23:00',
            'status' => 'active',
        ])->assertRedirect(route('admin.stores.index'));

        $this->assertEquals('TATA Chi Nhánh Bình Thạnh (Mới)', $store->fresh()->name);
    }

    public function test_admin_can_review_and_update_contacts(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $contact = Contact::create([
            'name' => 'Lê Hoàng Nam',
            'email' => 'nam@example.com',
            'phone' => '0909888777',
            'subject' => 'Góp ý giao hàng',
            'message' => 'Giao hàng rất nhanh và nóng hổi.',
            'status' => 'unread',
        ]);

        $this->actingAs($admin);

        // Viewing marks unread -> read
        $this->get(route('admin.contacts.show', $contact->id))->assertStatus(200);
        $this->assertEquals('read', $contact->fresh()->status);

        $this->patch(route('admin.contacts.update_status', $contact->id), [
            'status' => 'replied',
        ])->assertSessionHas('success');
        $this->assertEquals('replied', $contact->fresh()->status);
    }

    public function test_admin_can_manage_staff_and_settings_and_confirm_payment(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // Create staff account
        $this->post(route('admin.staff.store'), [
            'name' => 'Nhân viên Mới',
            'email' => 'newstaff@tata.vn',
            'phone' => '0903334455',
            'role' => 'staff',
            'status' => 'active',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
        ])->assertRedirect(route('admin.staff.index'));

        $newStaff = User::where('email', 'newstaff@tata.vn')->firstOrFail();
        $this->assertEquals('staff', $newStaff->role);

        // Admin cannot ban themselves
        $this->patch(route('admin.staff.toggle', $admin->id))->assertSessionHas('error');
        $this->assertEquals('active', $admin->fresh()->status);

        // Update settings
        $this->put(route('admin.settings.update'), [
            'site_name' => 'TATA Chicken House',
            'hotline' => '1900 9999',
            'email' => 'support@tata.vn',
            'shipping_fee_default' => 20000,
            'free_shipping_threshold' => 250000,
            'allow_guest_checkout' => '1',
            'bank_account_info' => 'VCB 999888777',
        ])->assertSessionHas('success');

        $this->assertEquals('1900 9999', Setting::get('hotline'));
        $this->get('/')->assertSee('1900 9999')->assertDontSee('Kênh Quản Trị');

        // Confirm order payment
        $order = Order::firstOrFail();
        $this->patch(route('admin.orders.confirm_payment', $order->id))->assertSessionHas('success');
        $this->assertEquals('paid', $order->fresh()->payment_status);

        // Auto-slug on product creation when slug omitted
        $category = Category::firstOrFail();
        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Gà Viên Phô Mai Mới',
            'slug' => '',
            'price' => 45000,
            'status' => 'active',
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Gà Viên Phô Mai Mới',
            'slug' => 'ga-vien-pho-mai-moi',
        ]);
    }

    public function test_admin_can_upload_and_preserve_product_image_via_storage(): void
    {
        Storage::fake('public');
        $admin = User::where('role', 'admin')->firstOrFail();
        $category = Category::firstOrFail();
        $this->actingAs($admin);

        // 1. Invalid file rejected
        $badRes = $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Món Ảnh Lỗi',
            'price' => 30000,
            'status' => 'active',
            'image_file' => UploadedFile::fake()->create('document.txt', 10, 'text/plain'),
        ]);
        $badRes->assertSessionHasErrors(['image_file']);

        // 2. Create product with valid image upload
        $file1 = UploadedFile::fake()->image('ga-sot-mat-ong.jpg', 600, 450);
        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Gà Sốt Mật Ong Mới',
            'price' => 59000,
            'status' => 'active',
            'image_file' => $file1,
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('slug', 'ga-sot-mat-ong-moi')->firstOrFail();
        $this->assertStringStartsWith('/storage/products/', (string) $product->image);
        $relative1 = substr($product->image, strlen('/storage/'));
        Storage::disk('public')->assertExists($relative1);

        // 3. Edit without selecting a new file preserves old image
        $this->put(route('admin.products.update', $product->id), [
            'category_id' => $category->id,
            'name' => 'Gà Sốt Mật Ong Đặc Biệt',
            'slug' => $product->slug,
            'price' => 62000,
            'status' => 'active',
            'image' => '',
        ])->assertRedirect(route('admin.products.index'));

        $this->assertEquals($product->image, $product->fresh()->image);
        Storage::disk('public')->assertExists($relative1);

        // 4. Edit with new file replaces image and deletes old stored file
        $file2 = UploadedFile::fake()->image('ga-sot-mat-ong-v2.png', 600, 450);
        $this->put(route('admin.products.update', $product->id), [
            'category_id' => $category->id,
            'name' => 'Gà Sốt Mật Ong Đặc Biệt',
            'slug' => $product->slug,
            'price' => 62000,
            'status' => 'active',
            'image_file' => $file2,
        ])->assertRedirect(route('admin.products.index'));

        $updatedImage = $product->fresh()->image;
        $this->assertNotEquals('/storage/' . $relative1, $updatedImage);
        Storage::disk('public')->assertMissing($relative1);
        Storage::disk('public')->assertExists(substr($updatedImage, strlen('/storage/')));
    }

    public function test_admin_can_moderate_soft_delete_and_restore_reviews(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $customer = User::where('role', 'customer')->firstOrFail();
        $product = Product::firstOrFail();

        $review = Review::create([
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'comment' => 'Món ăn rất ngon và giòn.',
            'status' => 'approved',
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.reviews.index', ['q' => 'ngon']))
            ->assertStatus(200)
            ->assertSee('Món ăn rất ngon và giòn.');

        $this->patch(route('admin.reviews.toggle', $review->id))->assertSessionHas('success');
        $this->assertEquals('hidden', $review->fresh()->status);

        $this->delete(route('admin.reviews.destroy', $review->id))->assertSessionHas('success');
        $this->assertSoftDeleted('reviews', ['id' => $review->id]);

        $this->patch(route('admin.reviews.restore', $review->id))->assertSessionHas('success');
        $this->assertNotSoftDeleted('reviews', ['id' => $review->id]);
    }

    public function test_admin_can_manage_customer_accounts_crud_and_product_inventory(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // 1. Customer CRUD (Create, Edit, Toggle, Soft Delete, Restore)
        $this->post(route('admin.customers.store'), [
            'name' => 'Khách Hàng Mới',
            'email' => 'khachmoi@example.com',
            'phone' => '0988777666',
            'status' => 'active',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
        ])->assertRedirect(route('admin.customers.index'));

        $customer = User::where('email', 'khachmoi@example.com')->firstOrFail();
        $this->assertEquals('customer', $customer->role);

        $this->put(route('admin.customers.update', $customer->id), [
            'name' => 'Khách Hàng Đã Sửa',
            'email' => 'khachmoi@example.com',
            'phone' => '0988777999',
            'status' => 'active',
        ])->assertRedirect(route('admin.customers.index'));
        $this->assertEquals('Khách Hàng Đã Sửa', $customer->fresh()->name);

        $this->delete(route('admin.customers.destroy', $customer->id))->assertRedirect(route('admin.customers.index'));
        $this->assertSoftDeleted('users', ['id' => $customer->id]);

        $this->patch(route('admin.customers.restore', $customer->id))->assertRedirect(route('admin.customers.index'));
        $this->assertNotSoftDeleted('users', ['id' => $customer->id]);

        // 2. Product Inventory Update & Filter
        $product = Product::where('slug', 'coca-cola')->firstOrFail();
        $this->patch(route('admin.products.update_stock', $product->id), [
            'stock_quantity' => 5,
        ])->assertSessionHas('success');
        $this->assertEquals(5, $product->fresh()->stock_quantity);

        $this->get(route('admin.products.index', ['stock' => 'low_stock']))
            ->assertStatus(200)
            ->assertSee('Coca-Cola')
            ->assertSee('Sắp hết (5)');
    }

    public function test_order_feedback_appears_in_admin_reviews_and_admin_can_reply_to_feedback_and_review(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $customer = User::where('role', 'customer')->firstOrFail();
        $product = Product::firstOrFail();

        $order = Order::create([
            'order_code' => 'TATA-FB-001',
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'phone' => '0901234567',
            'shipping_address' => '123 Nguyễn Huệ, Q1',
            'subtotal' => 99000,
            'discount_amount' => 0,
            'shipping_fee' => 15000,
            'total_amount' => 114000,
            'payment_method' => 'COD',
            'payment_status' => 'paid',
            'order_status' => Order::STATUS_COMPLETED,
        ]);

        $feedback = OrderFeedback::create([
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'rating' => 4,
            'comment' => 'Đóng gói kỹ, gà vẫn còn nóng giòn!',
            'status' => 'approved',
        ]);

        $review = Review::create([
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'comment' => 'Món ăn cực kỳ đậm đà!',
            'status' => 'approved',
        ]);

        $this->actingAs($admin);

        // Both OrderFeedback and Review appear in admin reviews page
        $this->get(route('admin.reviews.index'))
            ->assertStatus(200)
            ->assertSee('TATA-FB-001')
            ->assertSee('Đóng gói kỹ, gà vẫn còn nóng giòn!')
            ->assertSee('Món ăn cực kỳ đậm đà!');

        // Filter specifically by feedback type
        $this->get(route('admin.reviews.index', ['type' => 'feedback']))
            ->assertStatus(200)
            ->assertSee('TATA-FB-001')
            ->assertDontSee('Món ăn cực kỳ đậm đà!');

        // Admin replies to customer order feedback
        $this->patch(route('admin.reviews.feedback.reply', $feedback->id), [
            'admin_reply' => 'Cảm ơn bạn đã tin tưởng TATA Fast Food!',
        ])->assertSessionHas('success');

        $feedback->refresh();
        $this->assertEquals('Cảm ơn bạn đã tin tưởng TATA Fast Food!', $feedback->admin_reply);
        $this->assertEquals($admin->id, $feedback->replied_by);
        $this->assertNotNull($feedback->replied_at);

        // Admin replies to product review
        $this->patch(route('admin.reviews.reply', $review->id), [
            'admin_reply' => 'TATA rất vui vì bạn hài lòng với món ăn!',
        ])->assertSessionHas('success');

        $review->refresh();
        $this->assertEquals('TATA rất vui vì bạn hài lòng với món ăn!', $review->admin_reply);

        // Toggle, soft delete, and restore feedback
        $this->patch(route('admin.reviews.feedback.toggle', $feedback->id))->assertSessionHas('success');
        $this->assertEquals('hidden', $feedback->fresh()->status);

        $this->delete(route('admin.reviews.feedback.destroy', $feedback->id))->assertSessionHas('success');
        $this->assertSoftDeleted('order_feedbacks', ['id' => $feedback->id]);

        $this->patch(route('admin.reviews.feedback.restore', $feedback->id))->assertSessionHas('success');
        $this->assertNotSoftDeleted('order_feedbacks', ['id' => $feedback->id]);

        // Customer sees admin reply on order detail & product detail
        $this->actingAs($customer);
        $this->get(route('account.order.detail', $order->order_code))
            ->assertStatus(200)
            ->assertSee('Phản hồi từ TATA Fast Food')
            ->assertSee('Cảm ơn bạn đã tin tưởng TATA Fast Food!');

        $this->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('Phản hồi từ TATA Fast Food')
            ->assertSee('TATA rất vui vì bạn hài lòng với món ăn!');
    }

    public function test_laravel_storage_uploads_for_product_gallery_banner_qr_and_avatar(): void
    {
        Storage::fake('public');
        $admin = User::where('role', 'admin')->firstOrFail();
        $category = Category::firstOrFail();
        $customer = User::where('role', 'customer')->firstOrFail();

        $this->actingAs($admin);

        // Product primary + gallery upload
        $mainImg = UploadedFile::fake()->image('main.jpg', 500, 400);
        $gal1 = UploadedFile::fake()->image('gal1.jpg', 500, 400);
        $gal2 = UploadedFile::fake()->image('gal2.png', 500, 400);

        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Gà Bộ Sưu Tập Storage',
            'price' => 75000,
            'status' => 'active',
            'image_file' => $mainImg,
            'gallery_files' => [$gal1, $gal2],
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('slug', 'ga-bo-suu-tap-storage')->with('images')->firstOrFail();
        $this->assertCount(2, $product->images);
        foreach ($product->images as $img) {
            $this->assertStringStartsWith('/storage/products/gallery/', $img->image_path);
            Storage::disk('public')->assertExists(substr($img->image_path, strlen('/storage/')));
        }

        // Banner upload via Laravel Storage
        $bannerImg = UploadedFile::fake()->image('promo-banner.jpg', 1200, 400);
        $this->post(route('admin.banners.store'), [
            'title' => 'Banner Storage Mới',
            'image_file' => $bannerImg,
            'status' => 'active',
            'sort_order' => 1,
        ])->assertRedirect(route('admin.banners.index'));

        $banner = Banner::where('title', 'Banner Storage Mới')->firstOrFail();
        $this->assertStringStartsWith('/storage/banners/', (string) $banner->image);
        Storage::disk('public')->assertExists(substr($banner->image, strlen('/storage/')));

        // Setting QR image upload via Laravel Storage
        $qrImg = UploadedFile::fake()->image('custom-qr.png', 300, 300);
        $this->put(route('admin.settings.update'), [
            'site_name' => 'TATA Fast Food',
            'hotline' => '1900 1234',
            'email' => 'hotro@tata.vn',
            'shipping_fee_default' => 15000,
            'free_shipping_threshold' => 300000,
            'bank_qr_image_file' => $qrImg,
        ])->assertSessionHas('success');

        $qrPath = Setting::get('bank_qr_image');
        $this->assertStringStartsWith('/storage/qr/', $qrPath);
        Storage::disk('public')->assertExists(substr($qrPath, strlen('/storage/')));

        // Customer avatar upload & removal via Laravel Storage
        $this->actingAs($customer);
        $avatar = UploadedFile::fake()->image('user-avatar.webp', 250, 250);
        $this->post(route('account.profile.update'), [
            'name' => $customer->name,
            'phone' => '0901234567',
            'avatar' => $avatar,
        ])->assertSessionHas('success');

        $customer->refresh();
        $avatarRelative = substr((string) $customer->avatar, strlen('/storage/'));
        Storage::disk('public')->assertExists($avatarRelative);

        $this->post(route('account.profile.update'), [
            'name' => $customer->name,
            'phone' => '0901234567',
            'remove_avatar' => '1',
        ])->assertSessionHas('success');

        $this->assertNull($customer->fresh()->avatar);
        Storage::disk('public')->assertMissing($avatarRelative);
    }
}
