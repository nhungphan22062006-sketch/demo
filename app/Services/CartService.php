<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Session;
use RuntimeException;

class CartService
{
    public function getCart(?User $user = null): Cart
    {
        if ($user) {
            $cart = Cart::firstOrCreate(['user_id' => $user->id]);
            // If session had a guest cart, merge it
            $sessionKey = Session::getId();
            if ($sessionKey) {
                $this->mergeGuestCartToUser($sessionKey, $user);
            }
            return $cart->load(['items.product', 'items.product.category']);
        }

        $sessionKey = Session::getId();
        $cart = Cart::firstOrCreate(['session_key' => $sessionKey]);

        return $cart->load(['items.product', 'items.product.category']);
    }

    public function addItem(Cart $cart, int $productId, int $quantity = 1, array $selectedOptions = []): CartItem
    {
        $product = Product::active()->findOrFail($productId);
        if (!$product->isInStock()) {
            throw new RuntimeException("Sản phẩm '{$product->name}' hiện đã hết hàng.");
        }

        $unitPrice = $product->current_price;

        // Check if an identical item exists (same product and same options)
        $existingItem = $cart->items()
            ->where('product_id', $productId)
            ->get()
            ->first(function (CartItem $item) use ($selectedOptions) {
                return $item->selected_options == $selectedOptions;
            });

        $desiredQuantity = ($existingItem ? $existingItem->quantity : 0) + $quantity;
        if (!$product->hasEnoughStock($desiredQuantity)) {
            throw new RuntimeException("Sản phẩm '{$product->name}' chỉ còn {$product->stock_quantity} phần trong kho.");
        }

        if ($existingItem) {
            $existingItem->quantity = $desiredQuantity;
            $existingItem->unit_price_snapshot = $unitPrice;
            $existingItem->save();

            return $existingItem;
        }

        return $cart->items()->create([
            'product_id' => $productId,
            'quantity' => $quantity,
            'selected_options' => $selectedOptions,
            'unit_price_snapshot' => $unitPrice,
        ]);
    }

    public function updateQuantity(int $cartItemId, int $quantity): ?CartItem
    {
        $cartItem = CartItem::find($cartItemId);
        if (!$cartItem) {
            return null;
        }

        if ($quantity <= 0) {
            $cartItem->delete();
            return null;
        }

        if ($cartItem->product && !$cartItem->product->hasEnoughStock($quantity)) {
            throw new RuntimeException("Sản phẩm '{$cartItem->product->name}' chỉ còn {$cartItem->product->stock_quantity} phần trong kho.");
        }

        $cartItem->quantity = $quantity;
        // update snapshot with current DB price
        if ($cartItem->product) {
            $cartItem->unit_price_snapshot = $cartItem->product->current_price;
        }
        $cartItem->save();

        return $cartItem;
    }

    public function removeItem(int $cartItemId): bool
    {
        $cartItem = CartItem::find($cartItemId);
        if ($cartItem) {
            return (bool) $cartItem->delete();
        }

        return false;
    }

    public function clearCart(Cart $cart): void
    {
        $cart->items()->delete();
    }

    public function mergeGuestCartToUser(string $sessionKey, User $user): void
    {
        $guestCart = Cart::where('session_key', $sessionKey)->first();
        if (!$guestCart || $guestCart->user_id === $user->id) {
            return;
        }

        $userCart = Cart::firstOrCreate(['user_id' => $user->id]);

        foreach ($guestCart->items as $item) {
            $existingItem = $userCart->items()
                ->where('product_id', $item->product_id)
                ->get()
                ->first(function (CartItem $uItem) use ($item) {
                    return $uItem->selected_options == $item->selected_options;
                });

            if ($existingItem) {
                $existingItem->quantity += $item->quantity;
                $existingItem->save();
                $item->delete();
            } else {
                $item->cart_id = $userCart->id;
                $item->save();
            }
        }

        $guestCart->delete();
    }
}
