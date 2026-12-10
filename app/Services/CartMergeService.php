<?php

/* -------------------
   Folds a guest session cart into the authenticated user's database
   cart for a verified user signing in or registering.
------------------- */

namespace App\Services;

use App\Models\Client\Wishlist;
use App\Models\Frontend\Cart;
use App\Models\Frontend\CartItem;
use App\Models\Manage\Products\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CartMergeService
{
    // ---------------
    // Merge the guest session cart into $userId's database cart, then
    // clear the session cart. Safe to call even if there is nothing
    // to merge.
    // ---------------
    public static function merge(int $userId): void
    {
        $sessionCart = session('cart', []);

        if (empty($sessionCart)) {
            return;
        }

        DB::transaction(function () use ($userId, $sessionCart): void {
            // Serialize merges for this account, including creation of its first cart.
            User::whereKey($userId)->lockForUpdate()->firstOrFail();
            $cart = Cart::firstOrCreate(['user_id' => $userId]);

            foreach ($sessionCart as $item) {
                $productId = $item['product_id'] ?? null;
                $variantId = $item['variant_id'] ?? null;
                $quantity = max(1, (int) ($item['quantity'] ?? 1));

                if (!$productId) {
                    continue;
                }

                $product = Product::whereKey($productId)->sharedLock()->first();
                if (!$product) {
                    continue;
                }

                $variant = $variantId
                    ? $product->variants()->whereKey($variantId)->sharedLock()->first()
                    : null;
                if ($variantId && !$variant) {
                    continue;
                }

                $existing = CartItem::where([
                    'cart_id' => $cart->id,
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                ])->first();

                if ($existing) {
                    $existing->increment('quantity', $quantity);
                } else {
                    CartItem::create([
                        'cart_id'       => $cart->id,
                        'product_id'    => $productId,
                        'variant_id'    => $variantId,
                        'quantity'      => $quantity,
                        'price_at_time' => $item['price_at_time'] ?? ($variant?->sale_price ?? $variant?->price ?? $product->sale_price ?? $product->price),
                        'weight'        => $product->weight ?? 0,
                        'length'        => $product->length ?? 0,
                        'width'         => $product->width ?? 0,
                        'height'        => $product->height ?? 0,
                    ]);
                }

                Wishlist::removeForCartItem($userId, $productId, $variantId);
            }
        }, 3);

        session()->forget('cart');
    }
}
