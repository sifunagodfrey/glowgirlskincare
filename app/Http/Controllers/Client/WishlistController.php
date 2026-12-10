<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client\Wishlist;
use App\Models\Frontend\CartItem;
use App\Models\Manage\Products\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $items = Wishlist::with([
            'product.variants',
            'variant.variantAttributes.attribute',
            'variant.variantAttributes.attributeValue',
        ])
            ->where('user_id', $userId)
            ->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->where(fn ($query) => $query->whereNull('variant_id')->orWhereHas('variant'))
            ->whereNotExists(function ($query) use ($userId) {
                $query->selectRaw('1')->from('su_cart_items')
                    ->join('su_carts', 'su_carts.id', '=', 'su_cart_items.cart_id')
                    ->where('su_carts.user_id', $userId)
                    ->whereColumn('su_cart_items.product_id', 'su_wishlists.product_id')
                    ->where(fn ($variants) => $variants
                        ->whereNull('su_wishlists.variant_id')
                        ->orWhereColumn('su_cart_items.variant_id', 'su_wishlists.variant_id'));
            })
            ->latest('created_at')
            ->get()
            ->unique(fn ($item) => $item->product_id . ':' . $item->variant_id);

        return view('client.wishlist.index', compact('items'));
    }

    public function toggle(Request $request, int $productId)
    {
        $data = $request->validate(['variant_id' => ['nullable', 'integer', 'min:1']]);
        $variantId = isset($data['variant_id']) ? (int) $data['variant_id'] : null;
        $userId = $request->user()->id;
        $product = Product::where('is_active', true)->findOrFail($productId);

        if ($product->is_variant && $variantId === null) {
            throw ValidationException::withMessages(['variant_id' => 'Choose a product option before saving it.']);
        }

        if ($variantId !== null && (!$product->is_variant || !$product->variants()->whereKey($variantId)->exists())) {
            throw ValidationException::withMessages(['variant_id' => 'This option is unavailable for this product.']);
        }

        $status = DB::transaction(function () use ($userId, $productId, $variantId): string {
            User::whereKey($userId)->lockForUpdate()->firstOrFail();
            $inCart = CartItem::whereHas('cart', fn ($query) => $query->where('user_id', $userId))
                ->where('product_id', $productId)
                ->where('variant_id', $variantId)
                ->exists();

            if ($inCart) {
                Wishlist::removeForCartItem($userId, $productId, $variantId);

                return 'in_cart';
            }

            $saved = Wishlist::where('user_id', $userId)->where('product_id', $productId);
            if ((clone $saved)->where('variant_id', $variantId)->delete()) {
                return 'removed';
            }

            if ($variantId !== null) {
                // Replace a legacy product-only bookmark with the chosen variant.
                $saved->whereNull('variant_id')->delete();
            }

            Wishlist::create([
                'user_id' => $userId,
                'product_id' => $productId,
                'variant_id' => $variantId,
            ]);

            return 'added';
        }, 3);

        return response()->json(['status' => $status]);
    }

    public function remove(Request $request, int $productId)
    {
        $data = $request->validate(['variant_id' => ['nullable', 'integer', 'min:1']]);

        Wishlist::where('user_id', $request->user()->id)
            ->where('product_id', $productId)
            ->where('variant_id', $data['variant_id'] ?? null)
            ->delete();

        return redirect()->route('client.wishlist.index')
            ->with('success', 'Item removed from your wishlist.');
    }
}
