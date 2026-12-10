<?php

/* -------------------
   Assigning staff to a store with a per-store role (store_manager,
   cashier). A user can be assigned to more than one store,
   with the same or a different role at each.
------------------- */

namespace App\Http\Controllers\Manage\Pos\Stores;

use App\Http\Controllers\Controller;
use App\Models\Store\Store;
use App\Models\Store\StoreUser;
use App\Models\User;
use App\Models\Users\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class StoreStaffController extends Controller
{
    // ---------------
    // List staff currently assigned to a store
    // ---------------
    public function index(string $storeId): View
    {
        $store = Store::findOrFail($storeId);
        $staff = StoreUser::with(['user', 'role'])
            ->where('store_id', $store->id)
            ->orderByDesc('is_active')
            ->get();

        $storeRoles = UserRole::whereIn('slug', ['store_manager', 'cashier'])->get();

        return view('manage.pos.stores.staff.index', compact('store', 'staff', 'storeRoles'));
    }

    // ---------------
    // Assign a user to this store with a role. Reactivates an existing
    // (store, user) pairing instead of creating a duplicate row.
    // ---------------
    public function store(Request $request, string $storeId): RedirectResponse
    {
        $store = Store::findOrFail($storeId);

        Validator::make($request->all(), [
            'email'   => 'required|email|exists:su_users,email',
            'role_id' => 'required|integer|exists:su_roles,id',
        ])->validate();

        // There is no user-search endpoint yet to populate a picker, so
        // staff are looked up by email here instead of a raw user id.
        $user = User::where('email', $request->email)->firstOrFail();

        StoreUser::updateOrCreate(
            ['store_id' => $store->id, 'user_id' => $user->id],
            ['role_id' => $request->role_id, 'is_active' => true]
        );

        return back()->with('success', $user->first_name . ' assigned to this store.');
    }

    // ---------------
    // Change a staff member's role at this store, or reactivate them
    // ---------------
    public function update(Request $request, string $storeId, string $staffId): RedirectResponse
    {
        $assignment = StoreUser::where('store_id', $storeId)->findOrFail($staffId);

        Validator::make($request->all(), [
            'role_id'   => 'required|integer|exists:su_roles,id',
            'is_active' => 'nullable|boolean',
        ])->validate();

        $assignment->update([
            'role_id'   => $request->role_id,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Staff assignment updated.');
    }

    // ---------------
    // Remove a staff member from this store (does not touch their
    // account or their assignment to any other store).
    // ---------------
    public function destroy(string $storeId, string $staffId): RedirectResponse
    {
        StoreUser::where('store_id', $storeId)->findOrFail($staffId)->delete();

        return back()->with('success', 'Staff member removed from this store.');
    }
}


