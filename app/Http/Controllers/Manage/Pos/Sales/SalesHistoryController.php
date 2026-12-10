<?php

namespace App\Http\Controllers\Manage\Pos\Sales;

use App\Http\Controllers\Controller;
use App\Models\Manage\Ecommerce\Order;
use App\Models\Store\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesHistoryController extends Controller
{
    // ---------------
    // All completed POS sales, filterable by store, status, date range
    // and free text (receipt / order code / customer).
    // ---------------
    public function index(Request $request): View
    {
        $orders = Order::with([
                'store:id,name,code,currency',
                'cashier:id,first_name,last_name',
            ])
            ->where('channel', 'pos')
            ->when($request->store_id, fn ($q) => $q->where('store_id', $request->store_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim((string) $request->input('q'));
                $q->where(function ($w) use ($term) {
                    $w->where('receipt_number', 'like', "%{$term}%")
                      ->orWhere('order_code', 'like', "%{$term}%")
                      ->orWhere('customer_name', 'like', "%{$term}%");
                });
            })
            ->when($request->date_from, fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to, fn ($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $stores = Store::orderBy('name')->get(['id', 'name', 'code']);

        // ---------------
        // Summary metrics honour the same filters so a report can be
        // narrowed to a single store or date range.
        // ---------------
        $summaryQuery = Order::where('channel', 'pos')
            ->when($request->store_id, fn ($q) => $q->where('store_id', $request->store_id))
            ->when($request->date_from, fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to, fn ($q) => $q->whereDate('created_at', '<=', $request->date_to));

        $summary = [
            'count'   => (clone $summaryQuery)->count(),
            'revenue' => (float) (clone $summaryQuery)->sum('total'),
        ];

        return view('manage.pos.sales.history', compact('orders', 'stores', 'summary'));
    }
}