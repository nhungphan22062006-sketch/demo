<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionValue;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class CartController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected PricingService $pricingService
    ) {}

    public function index(Request $request): View
    {
        $cart = $this->cartService->getCart($request->user());
        $couponCode = session('applied_coupon');
        $userId = $request->user()?->id;

        $totals = $this->pricingService->calculateCartTotals($cart, $couponCode, $userId);
        $freeShipThreshold = (float) Setting::get('free_shipping_threshold', '300000');

        return view('frontend.cart.index', compact('cart', 'totals', 'couponCode', 'freeShipThreshold'));
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $productId = (int) $request->input('product_id');
        $quantity = max(1, (int) $request->input('quantity', 1));
        $optionsInput = (array) $request->input('options', []);

        $product = Product::active()->findOrFail($productId);

        $selectedOptions = [];
        foreach ($optionsInput as $optionId => $valueId) {
            $option = ProductOption::find($optionId);
            $val = ProductOptionValue::find($valueId);
            if ($option && $val) {
                $selectedOptions[] = [
                    'option_id' => $option->id,
                    'option_name' => $option->name,
                    'value_id' => $val->id,
                    'value_name' => $val->value,
                    'extra_price' => (float) $val->extra_price,
                ];
            }
        }

        $cart = $this->cartService->getCart($request->user());

        try {
            $this->cartService->addItem($cart, $product->id, $quantity, $selectedOptions);
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $cart->load('items');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Đã thêm '{$product->name}' vào giỏ hàng.",
                'cart_count' => $cart->total_quantity,
            ]);
        }

        return redirect()->route('cart.index')->with('success', "Đã thêm '{$product->name}' vào giỏ hàng.");
    }

    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $quantity = (int) $request->input('quantity', 1);

        try {
            $updatedItem = $this->cartService->updateQuantity($id, $quantity);
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->jsonCartResponse($request, 'Đã cập nhật số lượng món ăn.', $updatedItem);
        }

        return redirect()->route('cart.index')->with('success', 'Đã cập nhật số lượng món ăn.');
    }

    public function remove(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $this->cartService->removeItem($id);

        if ($request->expectsJson()) {
            return $this->jsonCartResponse($request, 'Đã xóa món khỏi giỏ hàng.');
        }

        return redirect()->route('cart.index')->with('success', 'Đã xóa món khỏi giỏ hàng.');
    }

    private function jsonCartResponse(Request $request, string $message, ?CartItem $updatedItem = null): JsonResponse
    {
        $cart = $this->cartService->getCart($request->user());
        $couponCode = session('applied_coupon');
        $totals = $this->pricingService->calculateCartTotals($cart, $couponCode, $request->user()?->id);
        $freeShipThreshold = (float) Setting::get('free_shipping_threshold', '300000');
        $remainingFreeShip = max(0.0, $freeShipThreshold - (float) $totals['subtotal']);

        $lineTotal = null;
        if ($updatedItem) {
            $updatedItem->load('product');
            $unitPrice = $updatedItem->product ? (float) $updatedItem->product->current_price : (float) $updatedItem->unit_price_snapshot;
            $optionsExtra = 0.0;
            if (!empty($updatedItem->selected_options) && is_array($updatedItem->selected_options)) {
                foreach ($updatedItem->selected_options as $opt) {
                    if (isset($opt['extra_price'])) {
                        $optionsExtra += (float) $opt['extra_price'];
                    }
                }
            }
            $lineTotal = ($unitPrice + $optionsExtra) * $updatedItem->quantity;
        }

        return response()->json([
            'message' => $message,
            'cart_count' => $cart->total_quantity,
            'item_quantity' => $updatedItem?->quantity ?? 0,
            'line_total_formatted' => $lineTotal !== null ? number_format($lineTotal) . 'đ' : null,
            'totals' => [
                'subtotal' => $totals['subtotal'],
                'subtotal_formatted' => number_format($totals['subtotal']) . 'đ',
                'discount_formatted' => '-' . number_format($totals['discount_amount']) . 'đ',
                'shipping_fee' => $totals['shipping_fee'],
                'shipping_formatted' => $totals['shipping_fee'] == 0 ? 'Miễn phí' : number_format($totals['shipping_fee']) . 'đ',
                'total_formatted' => number_format($totals['total_amount']) . 'đ',
                'free_ship_threshold' => $freeShipThreshold,
                'remaining_for_free_ship' => $remainingFreeShip,
                'remaining_for_free_ship_formatted' => number_format($remainingFreeShip) . 'đ',
                'free_ship_percent' => $freeShipThreshold > 0 ? min(100, (int) round(($totals['subtotal'] / $freeShipThreshold) * 100)) : 100,
            ],
        ]);
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $code = trim((string) $request->input('coupon_code', ''));
        if (empty($code)) {
            session()->forget('applied_coupon');
            return redirect()->route('cart.index')->with('info', 'Đã hủy mã giảm giá.');
        }

        $cart = $this->cartService->getCart($request->user());
        $totals = $this->pricingService->calculateCartTotals($cart, $code, $request->user()?->id);

        if (!$totals['coupon']) {
            session()->forget('applied_coupon');
            return redirect()->route('cart.index')->with('error', $totals['coupon_message'] ?: 'Mã giảm giá không hợp lệ.');
        }

        session(['applied_coupon' => $code]);

        return redirect()->route('cart.index')->with('success', 'Áp dụng mã giảm giá thành công: ' . $code);
    }
}
