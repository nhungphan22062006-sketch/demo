<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaptchaProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        config([
            'services.captcha.enabled' => true,
            'services.captcha.driver' => 'builtin',
        ]);
    }

    /**
     * Extract and compute the math CAPTCHA answer from the base64 SVG image in HTML.
     */
    private function extractMathAnswer(string $html): string
    {
        $svgMatched = preg_match('/data:image\/svg\+xml;base64,([A-Za-z0-9+\/=]+)/', $html, $svgMatches);
        $this->assertSame(1, $svgMatched, 'Expected SVG data URI CAPTCHA image in HTML.');

        $svgXml = base64_decode($svgMatches[1], true);
        $this->assertIsString($svgXml, 'Expected valid base64-encoded SVG content.');

        $textOnly = trim(preg_replace('/\s+/', ' ', strip_tags($svgXml)) ?? '');
        $matched = preg_match('/(\d+)\s*\+\s*(\d+)\s*=\s*\?/', $textOnly, $matches);
        $this->assertSame(1, $matched, 'Expected builtin math CAPTCHA question inside SVG.');

        return (string) ((int) $matches[1] + (int) $matches[2]);
    }

    public function test_auth_forms_render_builtin_captcha_and_honeypot_by_default(): void
    {
        $this->assertSame('builtin', config('services.captcha.driver'));

        foreach ([route('login'), route('register'), route('admin.login')] as $url) {
            $response = $this->get($url);
            $response->assertStatus(200)
                ->assertSee('Xác minh bạn là con người')
                ->assertSee('Giải phép tính bên dưới để tiếp tục.')
                ->assertSee('data:image/svg+xml;base64,', false)
                ->assertSee('name="captcha_answer"', false)
                ->assertSee('name="hp_website"', false);

            $this->extractMathAnswer($response->getContent());
        }
    }

    public function test_captcha_refresh_endpoint_issues_new_svg_challenge_and_updates_session(): void
    {
        $this->get(route('login'))->assertStatus(200);
        $refreshResponse = $this->getJson(route('captcha.refresh', 'customer_login'));

        $refreshResponse->assertStatus(200)
            ->assertJsonStructure(['image_src']);

        $imageSrc = (string) $refreshResponse->json('image_src');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $imageSrc);

        $answer = $this->extractMathAnswer($imageSrc);
        $this->post(route('login.post'), [
            'email' => 'minhanh@example.com',
            'password' => 'Tata@12345',
            'captcha_answer' => $answer,
        ])->assertRedirect(route('account.orders'));

        $this->assertAuthenticated();
    }

    public function test_customer_login_captcha_reload_and_submission_scenarios(): void
    {
        // 1. Direct POST without CAPTCHA is rejected
        $this->post(route('login.post'), [
            'email' => 'minhanh@example.com',
            'password' => 'Tata@12345',
        ])->assertSessionHasErrors(['captcha_answer']);
        $this->assertGuest();

        // 2. Empty CAPTCHA is rejected
        $this->get(route('login'));
        $this->post(route('login.post'), [
            'email' => 'minhanh@example.com',
            'password' => 'Tata@12345',
            'captcha_answer' => '',
        ])->assertSessionHasErrors(['captcha_answer']);
        $this->assertGuest();

        // 3. Direct POST guessing CAPTCHA without visiting GET / session challenge is rejected
        $this->flushSession();
        $this->post(route('login.post'), [
            'email' => 'minhanh@example.com',
            'password' => 'Tata@12345',
            'captcha_answer' => '10',
        ])->assertSessionHasErrors(['captcha_answer']);
        $this->assertGuest();

        // 4. Wrong CAPTCHA is rejected
        $loginPage = $this->get(route('login'));
        $correctAnswer = $this->extractMathAnswer($loginPage->getContent());
        $wrongAnswer = (string) ((int) $correctAnswer + 1);

        $this->post(route('login.post'), [
            'email' => 'minhanh@example.com',
            'password' => 'Tata@12345',
            'captcha_answer' => $wrongAnswer,
        ])->assertSessionHasErrors(['captcha_answer']);
        $this->assertGuest();

        // 5. Honeypot filled is rejected even with valid CAPTCHA
        $reloadedPage = $this->get(route('login'));
        $freshAnswer = $this->extractMathAnswer($reloadedPage->getContent());

        $this->post(route('login.post'), [
            'email' => 'minhanh@example.com',
            'password' => 'Tata@12345',
            'captcha_answer' => $freshAnswer,
            'hp_website' => 'https://bot.spam.example',
        ])->assertSessionHasErrors(['hp_website']);
        $this->assertGuest();

        // 6. Reload page and submit correct CAPTCHA -> allows login & preserves guest cart merge
        $product = Product::where('slug', 'pepsi')->firstOrFail();
        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect(route('cart.index'));
        $guestSessionId = session()->getId();
        $sessionCookie = config('session.cookie');

        $this->withCookie($sessionCookie, $guestSessionId)
            ->get(route('login'))
            ->assertStatus(200);
        $reloadedAfterCart = $this->withCookie($sessionCookie, $guestSessionId)
            ->get(route('login'))
            ->assertStatus(200);
        $answerAfterReload = $this->extractMathAnswer($reloadedAfterCart->getContent());

        $this->withCookie($sessionCookie, $guestSessionId)
            ->post(route('login.post'), [
                'email' => 'minhanh@example.com',
                'password' => 'Tata@12345',
                'captcha_answer' => $answerAfterReload,
            ])->assertRedirect(route('account.orders'));

        $this->assertAuthenticated();
        $user = User::where('email', 'minhanh@example.com')->firstOrFail();
        $cart = app(CartService::class)->getCart($user);
        $this->assertGreaterThanOrEqual(2, $cart->total_quantity);
    }

    public function test_customer_registration_captcha_and_honeypot_scenarios(): void
    {
        // 1. Missing CAPTCHA is rejected
        $this->post(route('register.post'), [
            'name' => 'Bot Register',
            'email' => 'bot1@example.com',
            'phone' => '0901112223',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
        ])->assertSessionHasErrors(['captcha_answer']);
        $this->assertDatabaseMissing('users', ['email' => 'bot1@example.com']);

        // 2. Empty CAPTCHA is rejected
        $this->get(route('register'));
        $this->post(route('register.post'), [
            'name' => 'Bot Register 2',
            'email' => 'bot2@example.com',
            'phone' => '0901112223',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
            'captcha_answer' => '   ',
        ])->assertSessionHasErrors(['captcha_answer']);
        $this->assertDatabaseMissing('users', ['email' => 'bot2@example.com']);

        // 3. Wrong CAPTCHA is rejected
        $regPage = $this->get(route('register'));
        $correctAnswer = $this->extractMathAnswer($regPage->getContent());

        $this->post(route('register.post'), [
            'name' => 'Người Dùng Thật',
            'email' => 'wrongcap@example.com',
            'phone' => '0901112223',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
            'captcha_answer' => (string) ((int) $correctAnswer + 5),
        ])->assertSessionHasErrors(['captcha_answer']);
        $this->assertDatabaseMissing('users', ['email' => 'wrongcap@example.com']);

        // 4. Honeypot filled is rejected
        $regPage2 = $this->get(route('register'));
        $answer2 = $this->extractMathAnswer($regPage2->getContent());

        $this->post(route('register.post'), [
            'name' => 'Bot Honeypot',
            'email' => 'honeypot@example.com',
            'phone' => '0901112223',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
            'captcha_answer' => $answer2,
            'hp_website' => 'spam-site',
        ])->assertSessionHasErrors(['hp_website']);
        $this->assertDatabaseMissing('users', ['email' => 'honeypot@example.com']);

        // 5. Correct CAPTCHA after reload allows registration
        $regPage3 = $this->get(route('register'));
        $answer3 = $this->extractMathAnswer($regPage3->getContent());

        $this->post(route('register.post'), [
            'name' => 'Khách Hàng Hợp Lệ',
            'email' => 'validhuman@example.com',
            'phone' => '0909123456',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
            'captcha_answer' => $answer3,
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'validhuman@example.com',
            'role' => 'customer',
        ]);
    }

    public function test_admin_login_captcha_and_honeypot_scenarios(): void
    {
        // 1. Direct POST without CAPTCHA is rejected
        $this->post(route('admin.login.post'), [
            'email' => 'admin@tata.vn',
            'password' => 'Tata@12345',
        ])->assertSessionHasErrors(['captcha_answer']);
        $this->assertGuest();

        // 2. Empty CAPTCHA is rejected
        $this->get(route('admin.login'));
        $this->post(route('admin.login.post'), [
            'email' => 'admin@tata.vn',
            'password' => 'Tata@12345',
            'captcha_answer' => '',
        ])->assertSessionHasErrors(['captcha_answer']);
        $this->assertGuest();

        // 3. Wrong CAPTCHA is rejected
        $adminPage = $this->get(route('admin.login'));
        $correctAnswer = $this->extractMathAnswer($adminPage->getContent());

        $this->post(route('admin.login.post'), [
            'email' => 'admin@tata.vn',
            'password' => 'Tata@12345',
            'captcha_answer' => (string) ((int) $correctAnswer + 2),
        ])->assertSessionHasErrors(['captcha_answer']);
        $this->assertGuest();

        // 4. Honeypot filled is rejected
        $adminPage2 = $this->get(route('admin.login'));
        $answer2 = $this->extractMathAnswer($adminPage2->getContent());

        $this->post(route('admin.login.post'), [
            'email' => 'admin@tata.vn',
            'password' => 'Tata@12345',
            'captcha_answer' => $answer2,
            'hp_website' => 'https://bot.admin.example',
        ])->assertSessionHasErrors(['hp_website']);
        $this->assertGuest();

        // 5. Customer with valid CAPTCHA still blocked by admin role check
        $adminPage3 = $this->get(route('admin.login'));
        $answer3 = $this->extractMathAnswer($adminPage3->getContent());

        $this->post(route('admin.login.post'), [
            'email' => 'minhanh@example.com',
            'password' => 'Tata@12345',
            'captcha_answer' => $answer3,
        ])->assertSessionHas('error');
        $this->assertGuest();

        // 6. Admin with valid CAPTCHA after reload logs in successfully
        $this->get(route('admin.login'))->assertStatus(200);
        $reloadedAdmin = $this->get(route('admin.login'))->assertStatus(200);
        $answer4 = $this->extractMathAnswer($reloadedAdmin->getContent());

        $this->post(route('admin.login.post'), [
            'email' => 'admin@tata.vn',
            'password' => 'Tata@12345',
            'captcha_answer' => $answer4,
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }
}
