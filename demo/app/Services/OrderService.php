<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        protected PricingService $pricingService,
        protected CartService $cartService
    ) {}

    /**
     * Create an order within a database transaction (BR-010).
     */
    public function createOrder(
        array $customerData,
        Cart $cart,
        ?string $couponCode = null,
        ?User $user = null
    ): Order {
        if ($cart->items->isEmpty()) {
            throw new Exception('Giỏ hàng của bạn đang trống.');
        }

        return DB::transaction(function () use ($customerData, $cart, $couponCode, $user) {
            // Recalculate totals strictly from database
            $userId = $user?->id;
            $totals = $this->pricingService->calculateCartTotals($cart, $couponCode, $userId);

            if ($totals['items_count'] === 0) {
                throw new Exception('Không có sản phẩm nào hợp lệ để đặt hàng.');
            }

            $order = Order::create([
                'order_code' => Order::generateOrderCode(),
                'user_id' => $userId,
                'customer_name' => $customerData['customer_name'],
                'phone' => $customerData['phone'],
                'email' => $customerData['email'] ?? null,
                'shipping_address' => $customerData['shipping_address'],
                'subtotal' => $totals['subtotal'],
                'discount_amount' => $totals['discount_amount'],
                'shipping_fee' => $totals['shipping_fee'],
                'total_amount' => $totals['total_amount'],
                'coupon_id' => $totals['coupon']?->id,
                'payment_method' => $customerData['payment_method'] ?? 'COD',
                'payment_status' => 'unpaid',
                'order_status' => Order::STATUS_PENDING,
                'note' => $customerData['note'] ?? null,
            ]);

            // Create order items (BR-007: snapshot name, unit price, and options) + deduct inventory
            foreach ($cart->items as $cartItem) {
                $product = Product::whereKey($cartItem->product_id)->lockForUpdate()->first();
                if (!$product) {
                    continue;
                }

                if (!$product->hasEnoughStock((int) $cartItem->quantity)) {
                    throw new Exception("Sản phẩm '{$product->name}' không đủ số lượng trong kho (còn {$product->stock_quantity}).");
                }

                $product->decrement('stock_quantity', (int) $cartItem->quantity);

                $optionsExtra = 0.0;
                if (!empty($cartItem->selected_options) && is_array($cartItem->selected_options)) {
                    foreach ($cartItem->selected_options as $opt) {
                        if (isset($opt['extra_price'])) {
                            $optionsExtra += (float) $opt['extra_price'];
                        }
                    }
                }

                $unitPrice = (float) $product->current_price + $optionsExtra;
                $lineTotal = $unitPrice * $cartItem->quantity;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $unitPrice,
                    'quantity' => $cartItem->quantity,
                    'options' => $cartItem->selected_options,
                    'line_total' => $lineTotal,
                ]);
            }

            // Record coupon usage if applicable
            if ($totals['coupon']) {
                CouponUsage::create([
                    'coupon_id' => $totals['coupon']->id,
                    'user_id' => $userId,
                    'order_id' => $order->id,
                    'discount_amount' => $totals['discount_amount'],
                    'used_at' => now(),
                ]);

                $totals['coupon']->increment('used_count');
            }

            // Create initial status history entry (BR-013)
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'old_status' => null,
                'new_status' => Order::STATUS_PENDING,
                'changed_by' => $userId,
                'note' => 'Đơn hàng được tạo thành công.',
                'created_at' => now(),
            ]);

            // Clear the cart
            $this->cartService->clearCart($cart);

            return $order;
        });
    }

    /**
     * Update order status with transition validation (Section 4.2 & BR-012, BR-013).
     */
    public function updateOrderStatus(Order $order, string $newStatus, ?string $note, User $changer): bool
    {
        if (!$order->canTransitionTo($newStatus)) {
            throw new Exception("Không thể chuyển trạng thái từ '{$order->order_status}' sang '{$newStatus}'.");
        }

        if ($newStatus === Order::STATUS_CANCELLED && empty(trim($note ?? ''))) {
            throw new Exception('Bắt buộc phải nhập lý do khi hủy đơn hàng.');
        }

        return DB::transaction(function () use ($order, $newStatus, $note, $changer) {
            $oldStatus = $order->order_status;
            $order->order_status = $newStatus;

            // Restore inventory if cancelling an active order
            if ($newStatus === Order::STATUS_CANCELLED && $oldStatus !== Order::STATUS_CANCELLED) {
                $order->loadMissing('items');
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::whereKey($item->product_id)->increment('stock_quantity', (int) $item->quantity);
                    }
                }
            }

            // If order completed and was COD, mark payment as paid
            if ($newStatus === Order::STATUS_COMPLETED && $order->payment_status === 'unpaid') {
                $order->payment_status = 'paid';
            }

            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'changed_by' => $changer->id,
                'note' => $note,
                'created_at' => now(),
            ]);

            return true;
        });
    }
}
