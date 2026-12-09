<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\MediaFile;
use App\Models\Order;
use App\Models\OrderFeedback;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UpgradeRequirementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_fr01_admin_can_view_and_reply_to_reviews_and_order_feedbacks_with_xss_protection(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $customer = User::where('role', 'customer')->firstOrFail();
        $product = Product::firstOrFail();
        $order = Order::firstOrFail();
        $order->update(['order_status' => Order::STATUS_COMPLETED]);

        $review = Review::create([
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'rating' => 4,
            'comment' => 'Gà giòn ngon, giao hơi chậm một chút.',
            'status' => 'approved',
        ]);

        $feedback = OrderFeedback::create([
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'comment' => 'Đóng gói cẩn thận.',
            'status' => 'approved',
        ]);

        // Customer cannot access admin review or order feedback endpoints
        $this->actingAs($customer);
        $this->get(route('admin.reviews.show', $review->id))->assertStatus(403);
        $this->post(route('admin.reviews.reply', $review->id), ['admin_reply' => 'Hack'])->assertStatus(403);
        $this->get(route('admin.order_feedbacks.index'))->assertStatus(403);

        // Admin views and replies to review (with XSS payload that must be escaped on output)
        $this->actingAs($admin);
        $this->get(route('admin.reviews.show', $review->id))
            ->assertStatus(200)
            ->assertSee('Gà giòn ngon, giao hơi chậm một chút.');

        $replyPayload = 'Cảm ơn bạn đã góp ý! <script>alert("xss")</script>';
        $this->post(route('admin.reviews.reply', $review->id), [
            'admin_reply' => $replyPayload,
        ])->assertSessionHas('success');

        $review->refresh();
        $this->assertEquals('Gà giòn ngon, giao hơi chậm một chút.', $review->comment);
        $this->assertEquals($replyPayload, $review->admin_reply);
        $this->assertEquals($admin->id, $review->replied_by);
        $this->assertNotNull($review->replied_at);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'review.replied',
            'target_id' => $review->id,
        ]);

        // Customer sees escaped admin reply on product page
        $this->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('Phản hồi từ TATA')
            ->assertSee('Cảm ơn bạn đã góp ý!')
            ->assertDontSee('<script>alert("xss")</script>', false);

        // Admin views and replies to order feedback
        $this->get(route('admin.order_feedbacks.index', ['reply_status' => 'unreplied']))
            ->assertStatus(200)
            ->assertSee($order->order_code);

        $this->post(route('admin.order_feedbacks.reply', $feedback->id), [
            'admin_reply' => 'TATA xin cảm ơn quý khách!',
        ])->assertSessionHas('success');

        $this->assertEquals('TATA xin cảm ơn quý khách!', $feedback->fresh()->admin_reply);
        $this->assertTrue(AuditLog::where('action', 'order_feedback.replied')->exists());

        $this->actingAs($customer);
        $this->get(route('account.order.detail', $order->order_code))
            ->assertStatus(200)
            ->assertSee('TATA xin cảm ơn quý khách!');
    }

    public function test_fr02_laravel_storage_uploads_persist_metadata_and_enforce_security(): void
    {
        Storage::fake('public');
        $admin = User::where('role', 'admin')->firstOrFail();
        $customer = User::where('role', 'customer')->firstOrFail();
        $category = Category::firstOrFail();

        // Customer cannot upload product image
        $this->actingAs($customer);
        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Unauthorized Product',
            'price' => 25000,
            'status' => 'active',
            'image_file' => UploadedFile::fake()->image('hack.jpg'),
        ])->assertStatus(403);

        // Customer invalid avatar (executable/script/oversize) rejected
        $this->post(route('account.profile.update'), [
            'name' => $customer->name,
            'phone' => '0901234567',
            'avatar' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors(['avatar']);

        // Customer valid avatar upload stores file and MediaFile metadata
        $avatar = UploadedFile::fake()->image('my-avatar.png', 200, 200);
        $this->post(route('account.profile.update'), [
            'name' => 'Nguyễn Minh Anh',
            'phone' => '0901234567',
            'avatar' => $avatar,
        ])->assertSessionHas('success');

        $customer->refresh();
        $this->assertStringStartsWith('/storage/avatars/', (string) $customer->avatar);
        $this->assertDatabaseHas('media_files', [
            'owner_id' => $customer->id,
            'collection' => 'avatars',
            'mediable_type' => User::class,
            'mediable_id' => $customer->id,
        ]);
        $avatarMedia = MediaFile::where('collection', 'avatars')->firstOrFail();
        Storage::disk('public')->assertExists($avatarMedia->path);

        // Admin product upload stores file and MediaFile metadata
        $this->actingAs($admin);
        $productImage = UploadedFile::fake()->image('ga-storage.webp', 600, 400);
        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Gà Storage Mới',
            'price' => 65000,
            'status' => 'active',
            'image_file' => $productImage,
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('slug', 'ga-storage-moi')->firstOrFail();
        $this->assertDatabaseHas('media_files', [
            'owner_id' => $admin->id,
            'collection' => 'products',
            'mediable_type' => Product::class,
            'mediable_id' => $product->id,
        ]);
    }

    public function test_fr04_soft_delete_and_restore_for_products_and_accounts_with_conflict_check(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $staff = User::where('role', 'staff')->firstOrFail();
        $customer = User::where('role', 'customer')->firstOrFail();
        $product = Product::where('slug', 'pepsi')->firstOrFail();

        $this->actingAs($admin);

        // 1. Soft delete product -> absent from public menu & active list, present in trashed=1
        $this->delete(route('admin.products.destroy', $product->id))
            ->assertRedirect(route('admin.products.index'));
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->get(route('products.show', 'pepsi'))->assertStatus(404);
        $this->get(route('admin.products.index', ['trashed' => 1]))
            ->assertStatus(200)
            ->assertSee('Pepsi');
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'product.soft_deleted',
            'target_id' => $product->id,
        ]);

        // 2. Category conflict prevents restore; restoring category unblocks product restore
        $category = Category::findOrFail($product->category_id);
        $category->delete();
        $this->patch(route('admin.products.restore', $product->id))
            ->assertSessionHas('error');
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $category->restore();
        $this->patch(route('admin.products.restore', $product->id))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success');
        $this->assertNotSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'product.restored',
            'target_id' => $product->id,
        ]);

        // 3. Soft deleted customer cannot log in and active session is rejected by middleware
        $this->delete(route('admin.customers.destroy', $customer->id))
            ->assertRedirect(route('admin.customers.index'));
        $this->assertSoftDeleted('users', ['id' => $customer->id]);

        auth()->logout();
        $this->post(route('login.post'), [
            'email' => $customer->email,
            'password' => 'Tata@12345',
        ])->assertSessionHas('error');
        $this->assertGuest();

        $this->actingAs($customer->fresh());
        $this->get(route('account.profile'))->assertRedirect(route('login'));
        $this->assertGuest();

        // RoleMiddleware enforces soft-delete rejection on admin routes too
        $this->actingAs($staff);
        $staff->delete();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        // 4. Admin restores staff account
        $staff->restore();
        $this->actingAs($admin);
        $this->delete(route('admin.staff.destroy', $staff->id))->assertRedirect(route('admin.staff.index'));
        $this->assertSoftDeleted('users', ['id' => $staff->id]);
        $this->patch(route('admin.staff.restore', $staff->id))->assertRedirect(route('admin.staff.index'));
        $this->assertNotSoftDeleted('users', ['id' => $staff->id]);
    }

    public function test_fr05_role_middleware_blocks_unauthorized_routes_and_prevents_role_escalation(): void
    {
        $staff = User::where('role', 'staff')->firstOrFail();
        $customer = User::where('role', 'customer')->firstOrFail();

        // Staff blocked from admin-only endpoints with 403 and audit log entry
        $this->actingAs($staff);
        $this->get(route('admin.products.index'))->assertStatus(403);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $staff->id,
            'action' => 'access.denied',
        ]);

        // Customer blocked from admin endpoints (including JSON) and cannot escalate role via profile update
        $this->actingAs($customer);
        $this->getJson(route('admin.orders.index'))->assertStatus(403);
        $this->post(route('account.profile.update'), [
            'name' => $customer->name,
            'phone' => '0901234567',
            'role' => 'admin',
        ])->assertSessionHas('success');
        $this->assertEquals('customer', $customer->fresh()->role);
    }
}
