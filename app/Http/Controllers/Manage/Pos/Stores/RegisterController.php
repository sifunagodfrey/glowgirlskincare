<?php

namespace App\Http\Controllers\Manage\Pos\Stores;

use App\Http\Controllers\Controller;
use App\Models\Store\Store;
use App\Models\Store\Register;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// -------------------
// Admin: tills at one store.
// A register is the physical counter / screen a cashier opens a
// session on. Created here; sessions are opened from the POS portal.
// -------------------
class RegisterController extends Controller
{
    // ---------------
    // List every till at this store
    // ---------------
    public function index(string $storeId): View
    {
        $store = Store::findOrFail($storeId);

        $registers = $store->registers()
            ->withCount(['sessions as open_sessions_count' => fn ($q) => $q->where('status', 'open')])
            ->withCount('sessions')
            ->orderBy('name')
            ->get();

        return view('manage.pos.stores.registers.index', compact('store', 'registers'));
    }

    // ---------------
    // Create form
    // ---------------
    public function create(string $storeId): View
    {
        $store    = Store::findOrFail($storeId);
        $register = new Register(['is_active' => true]);

        return view('manage.pos.stores.registers.create', compact('store', 'register'));
    }

    // ---------------
    // Persist a new till
    // ---------------
    public function store(Request $request, string $storeId): RedirectResponse
    {
        $store = Store::findOrFail($storeId);

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $store->registers()->create([
            'name'      => $data['name'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('manage.pos.stores.registers.index', $store->id)
            ->with('success', 'Register created.');
    }

    // ---------------
    // Edit form
    // ---------------
    public function edit(string $storeId, string $registerId): View
    {
        $store    = Store::findOrFail($storeId);
        $register = $store->registers()->findOrFail($registerId);

        return view('manage.pos.stores.registers.edit', compact('store', 'register'));
    }

    // ---------------
    // Update
    // ---------------
    public function update(Request $request, string $storeId, string $registerId): RedirectResponse
    {
        $store    = Store::findOrFail($storeId);
        $register = $store->registers()->findOrFail($registerId);

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        // A till with an open session cannot be deactivated - the
        // cashier would lose their screen mid-shift.
        if (! $request->boolean('is_active') && $this->hasOpenSession($register)) {
            return back()
                ->withErrors(['is_active' => 'Close the open session before deactivating this register.'])
                ->withInput();
        }

        $register->update([
            'name'      => $data['name'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('manage.pos.stores.registers.index', $store->id)
            ->with('success', 'Register updated.');
    }

    // ---------------
    // Toggle active status from the index
    // ---------------
    public function toggle(string $storeId, string $registerId): RedirectResponse
    {
        $store    = Store::findOrFail($storeId);
        $register = $store->registers()->findOrFail($registerId);

        if ($register->is_active && $this->hasOpenSession($register)) {
            return back()->withErrors([
                'register' => 'Close the open session before deactivating this register.',
            ]);
        }

        $register->update(['is_active' => ! $register->is_active]);

        return back()->with('success', $register->is_active
            ? 'Register activated.'
            : 'Register deactivated.');
    }

    // ---------------
    // Delete - only if no sessions were ever held on it
    // ---------------
    public function destroy(string $storeId, string $registerId): RedirectResponse
    {
        $store    = Store::findOrFail($storeId);
        $register = $store->registers()->findOrFail($registerId);

        if ($register->sessions()->exists()) {
            return back()->withErrors([
                'register' => 'This register has history and cannot be deleted. Deactivate it instead.',
            ]);
        }

        $register->delete();

        return redirect()
            ->route('manage.pos.stores.registers.index', $store->id)
            ->with('success', 'Register removed.');
    }

    // ---------------
    // Helpers
    // ---------------
    protected function hasOpenSession(Register $register): bool
    {
        return $register->sessions()->where('status', 'open')->exists();
    }
}