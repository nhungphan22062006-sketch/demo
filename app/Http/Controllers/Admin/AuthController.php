<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\CaptchaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        protected CaptchaService $captchaService
    ) {}

    /**
     * Display the dedicated admin login portal.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->isAdmin() || $user->isStaff()) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('home')->with('error', 'Tài khoản khách hàng không có quyền truy cập Kênh Quản Trị.');
        }

        return view('admin.auth.login');
    }

    /**
     * Authenticate an admin or staff user for the admin web channel.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        if ($this->captchaService->isBotDetected($request)) {
            return back()->withInput($request->only('email', 'remember'))
                ->withErrors(['hp_website' => 'Yêu cầu bị từ chối do phát hiện hành vi tự động (bot).']);
        }

        if (!$this->captchaService->verify($request, 'admin_login')) {
            return back()->withInput($request->only('email', 'remember'))
                ->withErrors(['captcha_answer' => 'Kết quả xác thực chống bot (CAPTCHA) không chính xác hoặc đã hết hạn. Vui lòng thử lại.']);
        }

        $credentials = $request->safe()->only(['email', 'password']);

        if (!Auth::attempt($credentials, (bool) $request->boolean('remember'))) {
            return back()->withInput($request->only('email', 'remember'))
                ->with('error', 'Thông tin đăng nhập không chính xác.');
        }

        $request->session()->regenerate();
        $user = Auth::user();

        if (!$user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->with('error', 'Tài khoản quản trị của bạn đã bị khóa hoặc ngừng hoạt động.');
        }

        if (!$user->isAdmin() && !$user->isStaff()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withInput($request->only('email', 'remember'))
                ->with('error', 'Chỉ tài khoản Quản trị (Admin) hoặc Nhân viên (Staff) mới được phép truy cập Kênh Quản Lý.');
        }

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', 'Đăng nhập Kênh Quản Lý thành công! Xin chào ' . $user->name);
    }

    /**
     * Log out from the admin web channel.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Đã đăng xuất khỏi Kênh Quản Lý.');
    }
}
