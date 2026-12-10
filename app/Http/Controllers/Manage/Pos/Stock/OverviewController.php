<?php

/* -------------------
   Cross-store stock read: one row per product/variant/store. Also
   where an admin places a product on a store ("Add products") and
   where a store stops carrying a product (destroy).

   Store stock is the source of truth. su_products.stock_quantity and
   su_product_variants.stock_quantity are cached totals derived from
   su_store_stock — they always reflect the sum of every store's rows
   that counts toward online stock. Every write goes through
   StoreStockService, which refreshes the cached totals.
------------------- */

namespace App\Http\Controllers\Manage\Pos\Stock;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\AuthorizesStoreActions;
use App\Models\Manage\Products\Product;
use App\Models\Store\Store;
use App\Models\Store\StoreStock;
use App\Services\StoreStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OverviewController extends Controller
{
    use AuthorizesStoreActions;

    // ---------------
    // Stock across every store, with filters.
    // ---------------
    public function index(Request $request): View
    {
        $stores = Store::orderBy('name')->get(['id', 'name', 'code', 'country']);

        $rows = StoreStock::query()
            ->with(['store:id,name,code', 'product:id,name,sku', 'variant:id,sku,variant_code'])
            ->when($request->store_id, fn ($q) => $q->where('store_id', $request->store_id))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim((string) $request->input('q'));
                $q->whereHas('product', fn ($p) =>
                    $p->where('name', 'like', "%{$term}%")
                      ->orWhere('sku', 'like', "%{$term}%"));
            })
            ->when($request->boolean('low_only'), fn ($q) =>
                $q->whereColumn('quantity', '<=', 'reorder_level'))
            ->orderBy('store_id')
            ->orderBy('product_id')
            ->paginate(50)
            ->withQueryString();

        return view('manage.pos.stock.overview.index', compact('stores', 'rows'));
    }

    // ---------------
    // Choose a store, then pick products and quantities to place on it.
    // ---------------
    public function create(Request $request): View
    {
        $stores = Store::active()->orderBy('name')->get(['id', 'name', 'country']);
        $store  = $request->filled('store_id') ? Store::find($request->store_id) : null;

        $products = collect();

        if ($store) {
            $products = Product::with('variants')
                ->where('is_active', true)
                ->whereIn('visibility', [$store->country, 'both'])
                ->orderBy('name')
                ->get();

            // ---------------
            // Existing store stock rows, grouped by product, so the picker can
            // hide fully-stocked products and only offer the missing variants.
            // variant_id = 0 in su_store_stock means "simple product line".
            // ---------------
            $existing = DB::table('su_store_stock')
                ->where('store_id', $store->id)
                ->whereIn('product_id', $products->pluck('id'))
                ->get(['product_id', 'variant_id'])
                ->groupBy('product_id');

            $products->each(function ($p) use ($existing) {
                $rows = $existing[$p->id] ?? collect();

                $p->stocked_variant_ids = $rows
                    ->pluck('variant_id')
                    ->map(fn ($id) => (int) $id)
                    ->filter()
                    ->values()
                    ->all();

                $p->stocked_simple = $rows->contains(fn ($r) => (int) $r->variant_id === 0);
            });
        }

        return view('manage.pos.stock.overview.create', compact('stores', 'store', 'products'));
    }

    // ---------------
    // Persist the allocations. Each line increments the store's row for
    // that product/variant by the amount entered; the cached product
    // total is refreshed afterwards by StoreStockService.
    // ---------------
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_id'           => 'required|integer|exists:su_stores,id',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:su_products,id',
            'items.*.variant_id' => 'nullable|integer|exists:su_product_variants,id',
            'items.*.quantity'   => 'required|integer|min:1',
        ]);

        $this->authorizeStore('adjust_stock', $validated['store_id']);

        $store = Store::findOrFail($validated['store_id']);

        // ---------------
        // Aggregate by product + variant so two rows for the same line
        // produce one ledger entry and one store-stock increment.
        // ---------------
        $aggregated = collect($validated['items'])
            ->groupBy(fn ($l) => $l['product_id'] . '-' . ($l['variant_id'] ?? 0))
            ->map(fn ($lines) => [
                'product_id' => (int) $lines->first()['product_id'],
                'variant_id' => $lines->first()['variant_id'] ?? null,
                'quantity'   => (int) $lines->sum('quantity'),
            ]);

        DB::transaction(function () use ($aggregated, $store, $request) {
            $service = app(StoreStockService::class);

            foreach ($aggregated as $line) {
                $service->apply(
                    (int) $store->id,
                    (int) $line['product_id'],
                    $line['variant_id'] ? (int) $line['variant_id'] : null,
                    (int) $line['quantity'],
                    'opening',
                    'allocation',
                    null,
                    'Stock placed on ' . $store->name,
                    (int) $request->user()->id,
                );
            }
        });

        $count = $aggregated->count();

        return redirect()
            ->route('manage.stock.overview.index', ['store_id' => $store->id])
            ->with('success', $count . ' product' . ($count === 1 ? '' : 's') . ' added to ' . $store->name . '.');
    }

    // ---------------
    // Remove a product (or variant) from a store. Only allowed when the
    // store's quantity is already zero, so the ledger stays honest.
    // ---------------
    public function destroy(StoreStock $stock): RedirectResponse
    {
        $this->authorizeStore('adjust_stock', $stock->store_id);

        if ((int) $stock->quantity !== 0) {
            return back()->withErrors([
                'stock' => 'Adjust the quantity to zero before removing this product from the store.',
            ]);
        }

        DB::transaction(function () use ($stock) {
            $productId = (int) $stock->product_id;
            $variantId = $stock->variant_id ? (int) $stock->variant_id : null;

            $stock->delete();

            app(StoreStockService::class)->refreshCachedTotals($productId, $variantId);
        });

        return back()->with('success', 'Product removed from this store.');
    }

    // ---------------
    // Alias for store(). The routed endpoint the view posts to is
    // /allocate, but the operation is identical under the
    // store-stock-is-truth model, so it delegates rather than
    // duplicating the validation and transaction.
    // ---------------
    public function allocate(Request $request): RedirectResponse
    {
        return $this->store($request);
    }
}
