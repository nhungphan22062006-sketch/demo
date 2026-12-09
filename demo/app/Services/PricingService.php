<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Setting;

class PricingService
{
    public function __construct(
        protected CouponService $couponService
    ) {}

    /**
     * Recalculates cart totals strictly from DB (BR-003, BR-008).
     *
     * @return array{
     *     subtotal: float,
     *     shipping_fee: float,
     *     discount_amount: float,
     *     total_amount: float,
     *     coupon: ?\App\Models\Coupon,
     *     items_count: int,
     *     coupon_message: string
     * }
     */
    public function calculateCartTotals(Cart $cart, ?string $couponCode = null, ?int $userId = null): array
    {
        $subtotal = 0.0;
        $totalItemsCount = 0;

        foreach ($cart->items as $item) {
            // Live DB product check
            $product = Product::active()->find($item->product_id);
            if (!$product) {
                continue;
            }

            $unitPrice = (float) $product->current_price;
            $optionsExtra = 0.0;

            if (!empty($item->selected_options) && is_array($item->selected_options)) {
                foreach ($item->selected_options as $opt) {
                    if (isset($opt['extra_price'])) {
                        $optionsExtra += (float) $opt['extra_price'];
                    }
                }
            }

            $lineTotal = ($unitPrice + $optionsExtra) * $item->quantity;
            $subtotal += $lineTotal;
            $totalItemsCount += $item->quantity;
        }

        // Calculate shipping fee from settings
        $defaultShipping = (float) (Setting::get('shipping_fee_default', '15000'));
        $freeShippingThreshold = (float) (Setting::get('free_shipping_threshold', '300000'));

        $shippingFee = ($subtotal > 0 && $subtotal < $freeShippingThreshold) ? $defaultShipping : 0.0;

        // Calculate coupon discount
        $couponResult = $this->couponService->validateAndApply($couponCode, $subtotal, $userId);
        $discountAmount = $couponResult['valid'] ? $couponResult['discount'] : 0.0;

        $totalAmount = max(0.0, round($subtotal - $discountAmount + $shippingFee, 2));

        return [
            'subtotal' => round($subtotal, 2),
            'shipping_fee' => round($shippingFee, 2),
            'discount_amount' => round($discountAmount, 2),
            'total_amount' => $totalAmount,
            'coupon' => $couponResult['valid'] ? $couponResult['coupon'] : null,
            'items_count' => $totalItemsCount,
            'coupon_message' => $couponResult['message'],
        ];
    }
}
