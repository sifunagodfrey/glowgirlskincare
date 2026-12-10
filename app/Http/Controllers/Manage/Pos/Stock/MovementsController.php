<?php

/* -------------------
   Read-only view of the stock movements ledger across all stores.
   There is deliberately no edit, update or delete action: the ledger
   is insert-only and written only by StoreStockService.
------------------- */

namespace App\Http\Controllers\Manage\Pos\Stock;

use App\Http\Controllers\Controller;
use App\Models\Store\StockMovement;
use App\Models\Store\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MovementsController extends Controller
{
    private const TYPES = [
        'opening', 'pos_sale', 'online_sale', 'online_cancel', 'adjustment',
        'stock_take', 'receiving', 'transfer', 'agent_issue', 'agent_return',
    ];

    // ---------------
    // Ledger list with store, type, staff, date and product filters
    // ---------------
    public function index(Request $request): View
    {
        $movements = StockMovement::with(['store', 'product', 'variant', 'user'])
            ->when($request->store_id, fn ($q) => $q->where('store_id', $request->store_id))
            ->when($request->type, fn ($q) => $q->where('type', $request->type))
            ->when($request->user_id, fn ($q) => $q->where('user_id', $request->user_id))
            ->when($request->date_from, fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to, fn ($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->when($request->search, fn ($q) => $q->whereHas('product', fn ($p) =>
                $p->where('name', 'like', '%' . $request->search . '%')))
            ->latest('created_at')
            ->paginate(50)
            ->withQueryString();

        $stores = Store::orderBy('name')->get(['id', 'name']);
        $types  = self::TYPES;

        return view('manage.pos.stock.movements.index', compact('movements', 'stores', 'types'));
    }
}