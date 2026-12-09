<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BannerController as AdminBannerController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ChatController as AdminChatController;
use App\Http\Controllers\Admin\ContactController as AdminContactController;
use App\Http\Controllers\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\OrderFeedbackController as AdminOrderFeedbackController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\Admin\StoreController as AdminStoreController;
use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\Frontend\AccountController;
use App\Http\Controllers\Frontend\AuthController;
use App\Http\Controllers\Frontend\CartController;
use App\Http\Controllers\Frontend\ChatController;
use App\Http\Controllers\Frontend\CheckoutController;
use App\Http\Controllers\Frontend\ContactController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\ProductController;
use App\Http\Controllers\Frontend\ReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - TATA Fast Food E-Commerce Platform
|--------------------------------------------------------------------------
*/

// Public Frontend Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/captcha/refresh/{context}', [CaptchaController::class, 'refresh'])
    ->whereIn('context', ['customer_login', 'customer_register', 'admin_login'])
    ->name('captcha.refresh');
Route::get('/san-pham', [ProductController::class, 'index'])->name('products.index');
Route::get('/san-pham/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/tim-kiem', [ProductController::class, 'search'])->name('products.search');
Route::get('/tim-kiem/goi-y', [ProductController::class, 'liveSearch'])->name('products.live_search');
Route::get('/cua-hang-va-lien-he', [ContactController::class, 'index'])->name('contact.index');
Route::post('/cua-hang-va-lien-he', [ContactController::class, 'submit'])->name('contact.submit');

// Customer <-> Admin Live Chat Routes
Route::get('/chat/messages', [ChatController::class, 'index'])->name('chat.messages');
Route::post('/chat/messages', [ChatController::class, 'store'])->name('chat.store');

// Cart Routes
Route::get('/gio-hang', [CartController::class, 'index'])->name('cart.index');
Route::post('/gio-hang', [CartController::class, 'add'])->name('cart.add');
Route::patch('/gio-hang/{item}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/gio-hang/{item}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/gio-hang/ma-giam-gia', [CartController::class, 'applyCoupon'])->name('cart.coupon');

// Checkout Routes
Route::get('/thanh-toan', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/thanh-toan', [CheckoutController::class, 'process'])->name('checkout.process');
Route::get('/thanh-toan/thanh-cong/{orderCode}', [CheckoutController::class, 'success'])->name('checkout.success');

// Authentication Routes (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/dang-nhap', [AuthController::class, 'login'])->name('login.post');
    Route::get('/dang-ky', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/dang-ky', [AuthController::class, 'register'])->name('register.post');
});

// Authenticated Customer Routes
Route::middleware(['auth', 'role:customer,staff,admin'])->group(function () {
    Route::post('/dang-xuat', [AuthController::class, 'logout'])->name('logout');
    Route::get('/tai-khoan', [AccountController::class, 'profile'])->name('account.profile');
    Route::post('/tai-khoan/cap-nhat', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::get('/tai-khoan/don-hang', [AccountController::class, 'orders'])->name('account.orders');
    Route::get('/tai-khoan/don-hang/{orderCode}', [AccountController::class, 'orderDetail'])->name('account.order.detail');
    Route::post('/tai-khoan/don-hang/{orderCode}/feedback', [AccountController::class, 'submitFeedback'])->name('account.order.feedback');
    Route::post('/san-pham/{slug}/danh-gia', [ReviewController::class, 'store'])->name('products.reviews.store');
});

// Admin Web Channel Authentication
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/dang-nhap', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/dang-nhap', [AdminAuthController::class, 'login'])->name('login.post');
    Route::post('/dang-xuat', [AdminAuthController::class, 'logout'])->middleware('auth')->name('logout');
});

// Admin & Staff Routes (Dashboard + Orders processing)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin,staff'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Orders Management
    Route::get('/don-hang', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/don-hang/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::patch('/don-hang/{order}/trang-thai', [AdminOrderController::class, 'updateStatus'])->name('orders.update_status');
    Route::patch('/don-hang/{order}/thanh-toan', [AdminOrderController::class, 'confirmPayment'])->name('orders.confirm_payment');

    // Admin-only Management Routes
    Route::middleware('role:admin')->group(function () {
        // Products Management
        Route::resource('san-pham', AdminProductController::class)->parameters(['san-pham' => 'product'])->names('products');
        Route::patch('/san-pham/{product}/trang-thai', [AdminProductController::class, 'toggleStatus'])->name('products.toggle');
        Route::patch('/san-pham/{product}/ton-kho', [AdminProductController::class, 'updateStock'])->name('products.update_stock');
        Route::patch('/san-pham/{id}/khoi-phuc', [AdminProductController::class, 'restore'])->name('products.restore');

        // Categories Management
        Route::resource('danh-muc', AdminCategoryController::class)->parameters(['danh-muc' => 'category'])->names('categories');

        // Coupons Management
        Route::resource('khuyen-mai', AdminCouponController::class)->parameters(['khuyen-mai' => 'coupon'])->names('coupons');
        Route::patch('/khuyen-mai/{coupon}/trang-thai', [AdminCouponController::class, 'toggleStatus'])->name('coupons.toggle');

        // Banners Management
        Route::resource('banner', AdminBannerController::class)->names('banners');
        Route::patch('/banner/{banner}/trang-thai', [AdminBannerController::class, 'toggleStatus'])->name('banners.toggle');

        // Stores Management
        Route::resource('cua-hang', AdminStoreController::class)->parameters(['cua-hang' => 'store'])->names('stores');
        Route::patch('/cua-hang/{store}/trang-thai', [AdminStoreController::class, 'toggleStatus'])->name('stores.toggle');

        // Contacts / Customer Feedback Management
        Route::get('/lien-he', [AdminContactController::class, 'index'])->name('contacts.index');
        Route::get('/lien-he/{contact}', [AdminContactController::class, 'show'])->name('contacts.show');
        Route::patch('/lien-he/{contact}/trang-thai', [AdminContactController::class, 'updateStatus'])->name('contacts.update_status');
        Route::delete('/lien-he/{contact}', [AdminContactController::class, 'destroy'])->name('contacts.destroy');

        // Direct Customer Chat Management
        Route::get('/tin-nhan', [AdminChatController::class, 'index'])->name('chats.index');
        Route::get('/tin-nhan/{conversation}/messages', [AdminChatController::class, 'messages'])->name('chats.messages');
        Route::post('/tin-nhan/{conversation}/gui', [AdminChatController::class, 'reply'])->name('chats.reply');

        // Customer Reviews Moderation
        Route::get('/danh-gia', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::get('/danh-gia/{review}', [AdminReviewController::class, 'show'])->name('reviews.show');
        Route::post('/danh-gia/{review}/tra-loi', [AdminReviewController::class, 'reply'])->name('reviews.reply');
        Route::patch('/danh-gia/{review}/trang-thai', [AdminReviewController::class, 'toggleStatus'])->name('reviews.toggle');
        Route::delete('/danh-gia/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');
        Route::patch('/danh-gia/{id}/khoi-phuc', [AdminReviewController::class, 'restore'])->name('reviews.restore');

        // Order Feedbacks Management
        Route::get('/phan-hoi-don-hang', [AdminOrderFeedbackController::class, 'index'])->name('order_feedbacks.index');
        Route::get('/phan-hoi-don-hang/{orderFeedback}', [AdminOrderFeedbackController::class, 'show'])->name('order_feedbacks.show');
        Route::post('/phan-hoi-don-hang/{orderFeedback}/tra-loi', [AdminOrderFeedbackController::class, 'reply'])->name('order_feedbacks.reply');
        Route::patch('/phan-hoi-don-hang/{orderFeedback}/trang-thai', [AdminOrderFeedbackController::class, 'toggleStatus'])->name('order_feedbacks.toggle');
        Route::delete('/phan-hoi-don-hang/{orderFeedback}', [AdminOrderFeedbackController::class, 'destroy'])->name('order_feedbacks.destroy');
        Route::patch('/phan-hoi-don-hang/{id}/khoi-phuc', [AdminOrderFeedbackController::class, 'restore'])->name('order_feedbacks.restore');
        // Customer Management
        Route::get('/khach-hang', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('/khach-hang/them-moi', [AdminCustomerController::class, 'create'])->name('customers.create');
        Route::post('/khach-hang', [AdminCustomerController::class, 'store'])->name('customers.store');
        Route::get('/khach-hang/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');
        Route::get('/khach-hang/{customer}/sua', [AdminCustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/khach-hang/{customer}', [AdminCustomerController::class, 'update'])->name('customers.update');
        Route::patch('/khach-hang/{customer}/trang-thai', [AdminCustomerController::class, 'toggleStatus'])->name('customers.toggle');
        Route::delete('/khach-hang/{customer}', [AdminCustomerController::class, 'destroy'])->name('customers.destroy');
        Route::patch('/khach-hang/{id}/khoi-phuc', [AdminCustomerController::class, 'restore'])->name('customers.restore');

        // Staff & Admin Accounts Management
        Route::resource('nhan-vien', AdminStaffController::class)->parameters(['nhan-vien' => 'staff'])->names('staff');
        Route::patch('/nhan-vien/{staff}/trang-thai', [AdminStaffController::class, 'toggleStatus'])->name('staff.toggle');
        Route::patch('/nhan-vien/{id}/khoi-phuc', [AdminStaffController::class, 'restore'])->name('staff.restore');

        // System Settings
        Route::get('/cai-dat', [AdminSettingController::class, 'index'])->name('settings.index');
        Route::put('/cai-dat', [AdminSettingController::class, 'update'])->name('settings.update');
    });
});
