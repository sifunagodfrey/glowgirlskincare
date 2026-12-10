<?php

/* -------------------
   Super-admin store management - create and manage stores in Kenya and
   Uganda. Route to this controller should carry the manage_stores
   permission (super_admin only, per the POS spec).
------------------- */

namespace App\Http\Controllers\Manage\Pos\Stores;

use App\Http\Controllers\Controller;
use App\Models\Manage\Shipping\County;
use App\Models\Manage\Shipping\Town;
use App\Models\Store\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class StoresController extends Controller
{
    // ---------------
    // List stores with search, country and status filters
    // ---------------
    public function index(): View
    {
        $query = Store::when(request('search'), fn ($q) =>
                $q->where('name', 'like', '%' . request('search') . '%')
                  ->orWhere('code', 'like', '%' . request('search') . '%'))
            ->when(request('country'), fn ($q) => $q->where('country', request('country')))
            ->when(request('status'), fn ($q) => $q->where('status', request('status')));

        $stores = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('manage.pos.stores.index', compact('stores'));
    }

    // ---------------
    // Show create store form
    // ---------------
    public function create(): View
    {
        $counties = County::orderBy('name')->get();
        // All towns, filtered client-side by the chosen county - avoids
        // an AJAX round trip for what is a short admin-only list.
        $towns    = Town::orderBy('name')->get(['id', 'name', 'county_id']);

        return view('manage.pos.stores.create', compact('counties', 'towns'));
    }

    // ---------------
    // Store a new store
    // ---------------
    public function store(Request $request): RedirectResponse
    {
        $this->validateStore($request);

        $code = $request->filled('code')
            ? strtoupper(trim($request->code))
            : strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $request->name), 0, 3)) . '-' . strtoupper(substr(uniqid(), -4));

        if (Store::where('code', $code)->exists()) {
            return back()->withInput()
                ->withErrors(['code' => 'This store code already exists.']);
        }

        $currency = $request->country === 'uganda' ? 'UGX' : 'KES';

        Store::create([
            'name'                  => $request->name,
            'code'                  => $code,
            'country'               => $request->country,
            'currency'              => $currency,
            'county_id'             => $request->county_id,
            'town_id'               => $request->town_id,
            'address'               => $request->address,
            'latitude'              => $request->latitude,
            'longitude'             => $request->longitude,
            'phone'                 => $request->phone,
            'email'                 => $request->email,
            'kra_pin'               => $request->kra_pin,
            'receipt_footer'        => $request->receipt_footer,
            'counts_toward_online'  => $request->boolean('counts_toward_online'),
            'status'                => 'active',
            'created_by'            => $request->user()->id,
        ]);

        return redirect()->route('manage.pos.stores.index')
            ->with('success', 'Store "' . $request->name . '" created successfully.');
    }

    // ---------------
    // Show edit store form
    // ---------------
    public function edit(string $id): View
    {
        $store    = Store::findOrFail($id);
        $counties = County::orderBy('name')->get();
        $towns    = Town::orderBy('name')->get(['id', 'name', 'county_id']);

        return view('manage.pos.stores.edit', compact('store', 'counties', 'towns'));
    }

    // ---------------
    // Update an existing store
    // ---------------
    public function update(Request $request, string $id): RedirectResponse
    {
        $store = Store::findOrFail($id);

        $this->validateStore($request, $store->id);

        $currency = $request->country === 'uganda' ? 'UGX' : 'KES';

        $store->update([
            'name'                  => $request->name,
            'country'               => $request->country,
            'currency'              => $currency,
            'county_id'             => $request->county_id,
            'town_id'               => $request->town_id,
            'address'               => $request->address,
            'latitude'              => $request->latitude,
            'longitude'             => $request->longitude,
            'phone'                 => $request->phone,
            'email'                 => $request->email,
            'kra_pin'               => $request->kra_pin,
            'receipt_footer'        => $request->receipt_footer,
            'counts_toward_online'  => $request->boolean('counts_toward_online'),
        ]);

        return redirect()->route('manage.pos.stores.index')
            ->with('success', 'Store "' . $store->name . '" updated successfully.');
    }

    // ---------------
    // Toggle a store between active and inactive
    // ---------------
    public function toggleStatus(string $id): RedirectResponse
    {
        $store     = Store::findOrFail($id);
        $newStatus = $store->status === 'active' ? 'inactive' : 'active';
        $store->update(['status' => $newStatus]);

        return redirect()->route('manage.pos.stores.index')
            ->with('success', 'Store status updated.');
    }

    // ---------------
    // Delete a store. Blocked if it still has stock or orders, since
    // a store is never meant to disappear once it has traded - use
    // toggleStatus to deactivate it instead.
    // ---------------
    public function destroy(string $id): RedirectResponse
    {
        $store = Store::findOrFail($id);

        $hasStock  = $store->stock()->where('quantity', '>', 0)->exists();
        $hasOrders = \App\Models\Manage\Ecommerce\Order::where('store_id', $store->id)->exists();

        if ($hasStock || $hasOrders) {
            return back()->withErrors([
                'store' => 'This store has stock or order history and cannot be deleted. Deactivate it instead.',
            ]);
        }

        $store->delete();

        return redirect()->route('manage.pos.stores.index')
            ->with('success', 'Store deleted.');
    }

    // ---------------
    // Shared validation rules
    // ---------------
    private function validateStore(Request $request, ?int $ignoreId = null): void
    {
        Validator::make($request->all(), [
            'name'                 => 'required|string|max:150',
            'code'                 => 'nullable|string|max:20|regex:/^[A-Za-z0-9_-]+$/',
            'country'              => 'required|in:kenya,uganda',
            'county_id'            => 'nullable|integer|exists:su_counties,id',
            'town_id'              => 'nullable|integer|exists:su_towns,id',
            'address'              => 'nullable|string|max:255',
            'latitude'             => 'nullable|numeric|between:-90,90',
            'longitude'            => 'nullable|numeric|between:-180,180',
            'phone'                => 'nullable|string|max:30',
            'email'                => 'nullable|email|max:150',
            'kra_pin'              => 'nullable|string|max:30',
            'receipt_footer'       => 'nullable|string|max:500',
            'counts_toward_online' => 'nullable|boolean',
        ])->validate();
    }
}