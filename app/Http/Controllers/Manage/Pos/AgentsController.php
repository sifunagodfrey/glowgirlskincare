<?php

/* -------------------
   Roaming sales agents: create, edit and deactivate. An agent is a
   su_users row with a su_sales_agents record pointing at a home store
   that supplies them. Their currency comes from the home store's
   country. Creating an agent also assigns them to the home store as
   a cashier so EnsureStoreAccess lets them into the POS portal.
------------------- */

namespace App\Http\Controllers\Manage\Pos;

use App\Http\Controllers\Controller;
use App\Models\Store\SalesAgent;
use App\Models\Store\Store;
use App\Models\Store\StoreUser;
use App\Models\User;
use App\Models\Users\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AgentsController extends Controller
{
    // ---------------
    // List agents with filters.
    // ---------------
    public function index(Request $request): View
    {
        $agents = SalesAgent::with(['user:id,first_name,last_name,email', 'homeStore:id,name,code'])
            ->when($request->store_id, fn ($q) => $q->where('home_store_id', $request->store_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $stores = Store::active()->orderBy('name')->get(['id', 'name', 'code', 'country']);

        return view('manage.pos.agents.index', compact('agents', 'stores'));
    }

    // ---------------
    // New agent form.
    // ---------------
    public function create(): View
    {
        $stores = Store::active()->orderBy('name')->get(['id', 'name', 'code', 'country']);

        return view('manage.pos.agents.create', compact('stores'));
    }

    // ---------------
    // Create a new agent.
    // ---------------
    public function store(Request $request): RedirectResponse
    {
        Validator::make($request->all(), [
            'email'         => 'required|email|exists:su_users,email',
            'home_store_id' => 'required|integer|exists:su_stores,id',
            'status'        => 'required|in:active,inactive',
        ])->validate();

        $user = User::where('email', $request->email)->firstOrFail();

        if (SalesAgent::where('user_id', $user->id)->exists()) {
            return back()->withErrors(['email' => 'That user is already an agent.'])->withInput();
        }

        $store         = Store::findOrFail($request->home_store_id);
        $cashierRoleId = UserRole::where('slug', 'cashier')->value('id');

        if ($cashierRoleId) {
            StoreUser::updateOrCreate(
                ['store_id' => $store->id, 'user_id' => $user->id],
                ['role_id' => $cashierRoleId, 'is_active' => true]
            );
        }

        SalesAgent::create([
            'user_id'       => $user->id,
            'home_store_id' => $store->id,
            'status'        => $request->status,
            'created_by'    => $request->user()->id,
        ]);

        return redirect()->route('manage.agents.index')
            ->with('success', 'Agent created.');
    }

    // ---------------
    // Edit agent form.
    // ---------------
    public function edit(string $id): View
    {
        $agent  = SalesAgent::with('user')->findOrFail($id);
        $stores = Store::active()->orderBy('name')->get(['id', 'name', 'code', 'country']);

        return view('manage.pos.agents.edit', compact('agent', 'stores'));
    }

    // ---------------
    // Update an agent.
    // ---------------
    public function update(Request $request, string $id): RedirectResponse
    {
        $agent = SalesAgent::findOrFail($id);

        Validator::make($request->all(), [
            'home_store_id' => 'required|integer|exists:su_stores,id',
            'status'        => 'required|in:active,inactive',
        ])->validate();

        $agent->update([
            'home_store_id' => $request->home_store_id,
            'status'        => $request->status,
        ]);

        return redirect()->route('manage.agents.index')
            ->with('success', 'Agent updated.');
    }

    // ---------------
    // Toggle active / inactive.
    // ---------------
    public function toggle(string $id): RedirectResponse
    {
        $agent = SalesAgent::findOrFail($id);

        $agent->update([
            'status' => $agent->status === 'active' ? 'inactive' : 'active',
        ]);

        return back()->with('success', 'Agent status updated.');
    }
}