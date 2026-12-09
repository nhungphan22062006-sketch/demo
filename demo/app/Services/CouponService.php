<?php

namespace App\Services;

use App\Models\Coupon;

class CouponService
{
    public function validateAndApply(?string $code, float $subtotal, ?int $userId = null): array
    {
        if (empty($code)) {
            return [
                'valid' => false,
                'coupon' => null,
                'discount' => 0.0,
                'message' => '',
            ];
        }

        $coupon = Coupon::where('code', strtoupper(trim($code)))->first();

        if (!$coupon) {
            return [
                'valid' => false,
                'coupon' => null,
                'discount' => 0.0,
                'message' => 'Mã giảm giá không tồn tại.',
            ];
        }

        $check = $coupon->isValidForAmount($subtotal, $userId);

        if (!$check['valid']) {
            return [
                'valid' => false,
                'coupon' => $coupon,
                'discount' => 0.0,
                'message' => $check['message'],
            ];
        }

        $discount = $coupon->calculateDiscount($subtotal);

        return [
            'valid' => true,
            'coupon' => $coupon,
            'discount' => $discount,
            'message' => 'Áp dụng mã giảm giá thành công!',
        ];
    }
}
