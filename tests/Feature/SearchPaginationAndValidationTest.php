<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchPaginationAndValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_search_with_pagination_preserves_keyword_and_filters_across_pages(): void
    {
        $category = Category::active()->firstOrFail();

        for ($i = 1; $i <= 26; $i++) {
            Product::create([
                'category_id' => $category->id,
                'name' => sprintf('Món Đặc Biệt %02d', $i),
                'slug' => sprintf('mon-dac-biet-%02d', $i),
                'description' => 'Món thử nghiệm phân trang tìm kiếm',
                'price' => 30000 + ($i * 1000),
                'stock_quantity' => 50,
                'status' => 'active',
                'is_featured' => false,
            ]);
        }

        // 1. Search keyword returning multiple pages (12 per page -> 3 pages for 26 items)
        $page1 = $this->get(route('products.index', [
            'q' => 'Món Đặc Biệt',
            'danh-muc' => $category->slug,
            'sap-xep' => 'price_asc',
        ]));

        $page1->assertStatus(200)
            ->assertSee('value="Món Đặc Biệt"', false)
            ->assertSee('Món Đặc Biệt 01')
            ->assertDontSee('Món Đặc Biệt 13')
            ->assertSee('page=2', false)
            ->assertSee('q=' . rawurlencode('Món Đặc Biệt'), false);

        // 2. Navigate to page 2 -> keyword and filters are kept
        $page2 = $this->get(route('products.index', [
            'q' => 'Món Đặc Biệt',
            'danh-muc' => $category->slug,
            'sap-xep' => 'price_asc',
            'page' => 2,
        ]));

        $page2->assertStatus(200)
            ->assertSee('value="Món Đặc Biệt"', false)
            ->assertSee('Món Đặc Biệt 13')
            ->assertDontSee('Món Đặc Biệt 01')
            ->assertSee('page=3', false)
            ->assertSee('q=' . rawurlencode('Món Đặc Biệt'), false);

        // 3. Navigate to page 3 -> continues showing results for initial keyword
        $page3 = $this->get(route('products.index', [
            'q' => 'Món Đặc Biệt',
            'danh-muc' => $category->slug,
            'sap-xep' => 'price_asc',
            'page' => 3,
        ]));

        $page3->assertStatus(200)
            ->assertSee('value="Món Đặc Biệt"', false)
            ->assertSee('Món Đặc Biệt 25')
            ->assertSee('Món Đặc Biệt 26');

        // 4. Keyword with no results shows friendly message without error
        $empty = $this->get(route('products.index', ['q' => 'tu-khoa-khong-ton-tai-abc']));
        $empty->assertStatus(200)
            ->assertSee('Không tìm thấy món ăn nào phù hợp với từ khóa')
            ->assertSee('tu-khoa-khong-ton-tai-abc');

        // 5. Clearing keyword shows normal catalog list again
        $cleared = $this->get(route('products.index', ['q' => '']));
        $cleared->assertStatus(200)
            ->assertSee('Tất Cả Món Ăn');
    }

    public function test_registration_and_login_validation_enforces_rules_and_keeps_safe_old_input(): void
    {
        // Empty required fields
        $emptyReg = $this->from(route('register'))->post(route('register.post'), []);
        $emptyReg->assertRedirect(route('register'))
            ->assertSessionHasErrors(['name', 'email', 'phone', 'password']);

        // Invalid email, invalid phone, short password (< 6), mismatched confirmation
        $invalidReg = $this->from(route('register'))->post(route('register.post'), [
            'name' => 'Nguyễn Văn Kiểm Thử',
            'email' => 'khong-hop-le',
            'phone' => 'abc123',
            'password' => '12345',
            'password_confirmation' => '54321',
        ]);
        $invalidReg->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email', 'phone', 'password']);

        $this->assertDatabaseMissing('users', ['name' => 'Nguyễn Văn Kiểm Thử']);
        $this->assertSame('Nguyễn Văn Kiểm Thử', session()->getOldInput('name'));
        $this->assertNull(session()->getOldInput('password'));

        // Follow redirect to verify inline Vietnamese errors render
        $this->followingRedirects()
            ->from(route('register'))
            ->post(route('register.post'), [
                'name' => 'Nguyễn Văn Kiểm Thử',
                'email' => 'khong-hop-le',
                'phone' => 'abc123',
                'password' => '12345',
                'password_confirmation' => '54321',
            ])
            ->assertSee('Địa chỉ email không đúng định dạng.')
            ->assertSee('Số điện thoại không đúng định dạng.')
            ->assertSee('Mật khẩu phải chứa ít nhất 6 ký tự.');

        // Direct JSON request with invalid data is rejected by backend
        $this->postJson(route('register.post'), [
            'name' => 'Direct Bot',
            'email' => 'bad-email',
            'phone' => 'invalid',
            'password' => '123',
            'password_confirmation' => '123',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'phone', 'password']);

        // Login empty fields
        $this->from(route('login'))
            ->post(route('login.post'), [])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_admin_product_validation_rejects_non_numeric_or_negative_price_and_invalid_stock(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $category = Category::active()->firstOrFail();
        $this->actingAs($admin);

        // Non-numeric price & negative stock & non-integer stock
        $resNonNumeric = $this->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Món Giá Chữ',
                'price' => 'abc',
                'stock_quantity' => 2.5,
                'status' => 'active',
            ]);
        $resNonNumeric->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors(['price', 'stock_quantity']);
        $this->assertDatabaseMissing('products', ['name' => 'Món Giá Chữ']);

        // Negative price & negative stock via direct JSON request
        $resNegative = $this->postJson(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Món Giá Âm',
            'price' => -10000,
            'stock_quantity' => -5,
            'status' => 'active',
        ]);
        $resNegative->assertStatus(422)
            ->assertJsonValidationErrors(['price', 'stock_quantity'])
            ->assertJsonFragment(['Giá bán phải lớn hơn hoặc bằng 0.'])
            ->assertJsonFragment(['Số lượng tồn kho không được âm.']);

        $this->assertDatabaseMissing('products', ['name' => 'Món Giá Âm']);

        // Valid product succeeds
        $resValid = $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Món Hợp Lệ',
            'price' => 45000,
            'sale_price' => 39000,
            'stock_quantity' => 20,
            'status' => 'active',
        ]);
        $resValid->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', ['name' => 'Món Hợp Lệ', 'price' => 45000]);
    }

    public function test_checkout_and_contact_validation_rejects_invalid_data_at_backend(): void
    {
        $customer = User::where('role', 'customer')->firstOrFail();
        $product = Product::active()->firstOrFail();
        $this->actingAs($customer);

        // Add an item to cart first
        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $orderCountBefore = Order::count();

        // Direct invalid checkout payload
        $this->postJson(route('checkout.process'), [
            'customer_name' => '',
            'phone' => 'khong-phai-sdt',
            'email' => 'sai-email',
            'shipping_address' => '',
            'payment_method' => 'crypto',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['customer_name', 'phone', 'email', 'shipping_address', 'payment_method']);

        $this->assertSame($orderCountBefore, Order::count());

        // Contact invalid payload
        $this->postJson(route('contact.submit'), [
            'name' => '',
            'email' => 'invalid-email',
            'phone' => 'invalid',
            'message' => '',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'message']);
    }
}
