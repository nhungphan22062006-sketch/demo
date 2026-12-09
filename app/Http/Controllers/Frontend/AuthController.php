<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\CaptchaService;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected CaptchaService $captchaService
    ) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('frontend.auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        if ($this->captchaService->isBotDetected($request)) {
            return back()->withInput($request->only('email', 'remember'))
                ->withErrors(['hp_website' => 'Yêu cầu bị từ chối do phát hiện hành vi tự động (bot).']);
        }

        if (!$this->captchaService->verify($request, 'customer_login')) {
            return back()->withInput($request->only('email', 'remember'))
                ->withErrors(['captcha_answer' => 'Kết quả xác thực chống bot (CAPTCHA) không chính xác hoặc đã hết hạn. Vui lòng thử lại.']);
        }

        $credentials = $request->safe()->only(['email', 'password']);
        $guestSessionId = $request->session()->getId();

        if (Auth::attempt($credentials, (bool) $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            if (!$user->isActive()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->with('error', 'Tài khoản của bạn đã bị khóa hoặc ngừng hoạt động.');
            }

            // Merge guest cart to user cart
            $this->cartService->mergeGuestCartToUser($guestSessionId, $user);

            return $this->redirectBasedOnRole($user)->with('success', 'Đăng nhập thành công! Chào mừng ' . $user->name);
        }

        return back()->withInput($request->only('email', 'remember'))
            ->with('error', 'Thông tin đăng nhập không chính xác hoặc tài khoản không tồn tại.');
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('frontend.auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        if ($this->captchaService->isBotDetected($request)) {
            return back()->withInput($request->except('password', 'password_confirmation', 'captcha_answer', 'hp_website'))
                ->withErrors(['hp_website' => 'Yêu cầu bị từ chối do phát hiện hành vi tự động (bot).']);
        }

        if (!$this->captchaService->verify($request, 'customer_register')) {
            return back()->withInput($request->except('password', 'password_confirmation', 'captcha_answer', 'hp_website'))
                ->withErrors(['captcha_answer' => 'Kết quả xác thực chống bot (CAPTCHA) không chính xác hoặc đã hết hạn. Vui lòng thử lại.']);
        }

        $data = $request->validated();
        $guestSessionId = $request->session()->getId();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'role' => 'customer',
            'status' => 'active',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        $this->cartService->mergeGuestCartToUser($guestSessionId, $user);

        return redirect()->route('home')->with('success', 'Đăng ký tài khoản thành công!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Đã đăng xuất thành công.');
    }

    protected function redirectBasedOnRole(User $user): RedirectResponse
    {
        if ($user->isAdmin() || $user->isStaff()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('account.orders'));
    }
}
