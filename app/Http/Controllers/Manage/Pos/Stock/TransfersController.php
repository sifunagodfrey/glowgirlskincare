<?php

/* -------------------
   Cross-store transfer list. Sending and receiving are handled by the
   store portal; an admin just needs visibility into every transfer.
------------------- */

namespace App\Http\Controllers\Manage\Pos\Stock;

use App\Http\Controllers\Controller;
use App\Models\Store\StockTransfer;
use App\Models\Store\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransfersController extends Controller
{
    // ---------------
    // All transfers across every store.
    // ---------------
    public function index(Request $request): View
    {
        $transfers = StockTransfer::with([
                'fromStore:id,name,code',
                'toStore:id,name,code',
                'fromAgent',
                'toAgent',
                'sender:id,first_name,last_name',
            ])
            ->when($request->store_id, fn ($q) => $q->where(function ($w) use ($request) {
                $w->where('from_store_id', $request->store_id)
                  ->orWhere('to_store_id', $request->store_id);
            }))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $stores = Store::orderBy('name')->get(['id', 'name']);

        return view('manage.pos.stock.transfers.index', compact('transfers', 'stores'));
    }

    // ---------------
    // Single transfer with lines.
    // ---------------
    public function show(string $id): View
    {
        $transfer = StockTransfer::with([
            'fromStore', 'toStore', 'fromAgent', 'toAgent',
            'sender', 'receiver', 'items.product', 'items.variant',
        ])->findOrFail($id);

        return view('manage.pos.stock.transfers.show', compact('transfer'));
    }
}