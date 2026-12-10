<?php

/* -------------------
   Admin "New Sale" landing page: pick a store, then hand the user
   off to the POS till for that store. Reuses the existing store
   picker endpoint (pos.dashboard.select-store) which already knows
   how to route admin and super_admin to any active store.
------------------- */

namespace App\Http\Controllers\Manage\Pos\Sales;

use App\Http\Controllers\Controller;
use App\Models\Store\Store;
use Illuminate\View\View;

class NewSaleController extends Controller
{
    public function index(): View
    {
        $stores = Store::active()
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'country', 'currency']);

        return view('manage.pos.sales.new', compact('stores'));
    }
}