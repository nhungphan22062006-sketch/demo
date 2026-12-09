<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PricingService;
use App\Services\VietQrService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected PricingService $pricingService,
        protected OrderService $orderService,
        protected VietQrService $vietQrService
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $cart = $this->cartService->getCart($request->user());

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Giỏ hàng của bạn đang trống.');
        }

        $couponCode = session('applied_coupon');
        $userId = $request->user()?->id;
        $totals = $this->pricingService->calculateCartTotals($cart, $couponCode, $userId);

        $bankInfo = Setting::get('bank_account_info', '');
        $qrData = $this->vietQrService->getPaymentData((float) $totals['total_amount'], 'TATA FAST FOOD');

        return view('frontend.checkout.index', compact('cart', 'totals', 'couponCode', 'bankInfo', 'qrData'));
    }

    public function process(CheckoutRequest $request): RedirectResponse
    {
        $cart = $this->cartService->getCart($request->user());

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Giỏ hàng của bạn đang trống.');
        }

        $couponCode = $request->input('coupon_code') ?: session('applied_coupon');

        try {
            $order = $this->orderService->createOrder(
                $request->validated(),
                $cart,
                $couponCode,
                $request->user()
            );

            session()->forget('applied_coupon');

            return redirect()->route('checkout.success', $order->order_code)
                ->with('success', 'Đặt hàng thành công!');
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'Lỗi khi tạo đơn hàng: ' . $e->getMessage());
        }
    }

    public function success(string $orderCode): View
    {
        $order = Order::where('order_code', $orderCode)
            ->with(['items.product', 'coupon'])
            ->firstOrFail();

        $bankInfo = Setting::get('bank_account_info', '');
        $qrData = $this->vietQrService->getPaymentData(
            (float) $order->total_amount,
            $order->order_code . ' ' . $order->phone
        );

        return view('frontend.checkout.success', compact('order', 'bankInfo', 'qrData'));
    }
}
