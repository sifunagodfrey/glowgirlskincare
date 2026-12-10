<?php

/* -------------------
   Admin view of stock adjustments across every store: review, create
   and approve. Same rules as the Store controller, via
   StoreStockService, but not limited to one store.
------------------- */

namespace App\Http\Controllers\Manage\Pos\Stock;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\AuthorizesStoreActions;
use App\Http\Requests\Store\StoreAdjustmentRequest;
use App\Models\Manage\Products\Product;
use App\Models\Store\StockAdjustment;
use App\Models\Store\Store;
use App\Services\StoreStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdjustmentsController extends Controller
{
    use AuthorizesStoreActions;

    public function __construct(private StoreStockService $stock)
    {
    }

    // ---------------
    // All adjustments, filter by store and pending / approved
    // ---------------
    public function index(Request $request): View
    {
        $adjustments = StockAdjustment::with(['store', 'product', 'variant', 'user', 'approver'])
            ->when($request->store_id, fn ($q) => $q->where('store_id', $request->store_id))
            ->when($request->status === 'pending', fn ($q) => $q->pending())
            ->when($request->status === 'approved', fn ($q) => $q->approved())
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $stores = Store::orderBy('name')->get(['id', 'name']);

        return view('manage.pos.stock.adjustments.index', compact('adjustments', 'stores'));
    }

    // ---------------
    // New adjustment form (admin picks the store)
    // ---------------
    public function create(Request $request): View
    {
        $stores  = Store::active()->orderBy('name')->get(['id', 'name', 'country']);
        $reasons = StockAdjustment::REASONS;
        $store   = $request->filled('store_id') ? Store::find($request->store_id) : null;
        $products = collect();

        // ---------------
        // Same rule as the store portal: only products assigned to this
        // store appear (su_product_store); all variants of those products
        // can be adjusted - a missing stock row is created on first use.
        // ---------------
        if ($store) {
            $products = Product::with('variants')
                ->carriedAt($store->id)
                ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                    $w->where('name', 'like', '%' . $request->q . '%')
                      ->orWhere('sku', 'like', '%' . $request->q . '%');
                }))
                ->orderBy('name')
                ->limit(30)
                ->get();
        }

        return view('manage.pos.stock.adjustments.create', compact('stores', 'reasons', 'store', 'products'));
    }

    // ---------------
    // Save an adjustment (admin requests are approved immediately)
    // ---------------
    public function store(StoreAdjustmentRequest $request): RedirectResponse
    {
        $this->authorizeStore('adjust_stock', $request->store_id);

        $this->stock->createAdjustment(
            $request->validated(),
            $request->user(),
            $this->storeCan('approve_stock_takes', $request->store_id)
        );

        return redirect()->route('manage.stock.adjustments.index')
            ->with('success', 'Adjustment saved.');
    }

    // ---------------
    // Approve a pending adjustment from any store
    // ---------------
    public function approve(Request $request, string $id): RedirectResponse
    {
        $adjustment = StockAdjustment::findOrFail($id);

        $this->authorizeStore('approve_stock_takes', $adjustment->store_id);

        $this->stock->approveAdjustment($adjustment, $request->user());

        return back()->with('success', 'Adjustment approved and stock updated.');
    }
}


