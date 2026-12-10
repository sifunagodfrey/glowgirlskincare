<?php

/* -------------------
   Cross-store list of stock receipts. Creation is normally done by
   store staff, but an admin can review every receipt from here.
------------------- */

namespace App\Http\Controllers\Manage\Pos\Stock;

use App\Http\Controllers\Controller;
use App\Models\Store\StockReceipt;
use App\Models\Store\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceivingController extends Controller
{
    // ---------------
    // List receipts, filterable by store.
    // ---------------
    public function index(Request $request): View
    {
        $receipts = StockReceipt::with(['store:id,name', 'receiver:id,first_name,last_name'])
            ->when($request->store_id, fn ($q) => $q->where('store_id', $request->store_id))
            ->latest('received_at')
            ->paginate(25)
            ->withQueryString();

        $stores = Store::orderBy('name')->get(['id', 'name']);

        return view('manage.pos.stock.receiving.index', compact('receipts', 'stores'));
    }

    // ---------------
    // Single receipt with lines.
    // ---------------
    public function show(string $id): View
    {
        $receipt = StockReceipt::with([
            'store', 'receiver', 'items.product', 'items.variant',
        ])->findOrFail($id);

        return view('manage.pos.stock.receiving.show', compact('receipt'));
    }
}