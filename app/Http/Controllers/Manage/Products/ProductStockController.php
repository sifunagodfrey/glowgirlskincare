<?php

namespace App\Http\Controllers\Manage\Products;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\AuthorizesStoreActions;
use App\Models\Manage\Products\Product;
use App\Models\Store\Store;
use App\Services\StoreStockService;
use App\Services\StorefrontCatalogCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductStockController extends Controller
{
    use AuthorizesStoreActions;

    public function update(Request $request, string $id, StoreStockService $stock): JsonResponse
    {
        $data = $request->validate([
            'store_id' => ['required', 'integer', 'exists:su_stores,id'],
            'variant_id' => ['nullable', 'integer', 'min:1'],
            'quantity_change' => ['required', 'integer', 'not_in:0', 'between:-2147483647,2147483647'],
        ]);

        $storeId = (int) $data['store_id'];
        $variantId = isset($data['variant_id']) ? (int) $data['variant_id'] : null;
        $change = (int) $data['quantity_change'];
        $this->authorizeStore('adjust_stock', $storeId);
        $this->authorizeStore('approve_stock_takes', $storeId);

        $balances = DB::transaction(function () use ($request, $id, $stock, $storeId, $variantId, $change) {
            $product = Product::query()->lockForUpdate()->findOrFail($id);
            if ($product->is_variant
                ? ! $variantId || ! $product->variants()->whereKey($variantId)->exists()
                : $variantId !== null) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Choose a saved variant for this product, or reload the editor if its type changed.',
                ]);
            }

            $store = Store::findOrFail($storeId);
            if ($change > 0 && ($store->status !== 'active' || ! $product->stores()->whereKey($storeId)->exists())) {
                throw ValidationException::withMessages([
                    'store_id' => 'To add stock, the store must be active and selected under saved Store Availability.',
                ]);
            }

            $row = $product->storeStockRows()->where('store_id', $storeId)
                ->where('variant_id', $variantId ?? 0)->lockForUpdate()->first();
            $remaining = ($row?->quantity ?? 0) + $change;
            if ($remaining > 2147483647) {
                throw ValidationException::withMessages(['quantity_change' => 'The resulting stock quantity is too high.']);
            }
            if ($change < 0 && $remaining < ($row?->reserved_quantity ?? 0)) {
                throw ValidationException::withMessages([
                    'quantity_change' => 'This change would remove more units than are available. Reserved units must stay in stock.',
                ]);
            }

            $stock->createAdjustment([
                'store_id' => $storeId,
                'product_id' => $product->id,
                'variant_id' => $variantId,
                'quantity_change' => $change,
                'reason' => 'correction',
                'notes' => 'Adjusted from the product editor.',
            ], $request->user(), true);

            DB::afterCommit(fn () => StorefrontCatalogCache::invalidate());

            return $product->storeStockRows()->get(['store_id', 'variant_id', 'quantity', 'reserved_quantity']);
        }, 3);

        return response()->json(['balances' => $balances]);
    }
}
