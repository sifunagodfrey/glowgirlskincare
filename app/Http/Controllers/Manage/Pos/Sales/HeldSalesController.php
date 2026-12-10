<?php

namespace App\Http\Controllers\Manage\Pos\Sales;

use App\Http\Controllers\Controller;
use App\Models\Store\HeldSale;
use App\Models\Store\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HeldSalesController extends Controller
{
    // ---------------
    // All held sales, filterable by store and status.
    // ---------------
    public function index(Request $request): View
    {
        $sales = HeldSale::with([
                'store:id,name,code,currency',
                'user:id,first_name,last_name',
            ])
            ->when($request->store_id, fn ($q) => $q->where('store_id', $request->store_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim((string) $request->input('q'));
                $q->where(function ($w) use ($term) {
                    $w->where('reference', 'like', "%{$term}%")
                      ->orWhere('customer_name', 'like', "%{$term}%");
                });
            })
            ->latest('held_at')
            ->paginate(25)
            ->withQueryString();

        $stores = Store::orderBy('name')->get(['id', 'name', 'code']);

        // ---------------
        // Summary metrics honour the store filter so a single store's
        // held total can be read at a glance.
        // ---------------
        $summaryQuery = HeldSale::held()
            ->when($request->store_id, fn ($q) => $q->where('store_id', $request->store_id));

        $summary = [
            'count'  => (clone $summaryQuery)->count(),
            'value'  => (float) (clone $summaryQuery)->sum('total'),
        ];

        return view('manage.pos.sales.held', compact('sales', 'stores', 'summary'));
    }
}