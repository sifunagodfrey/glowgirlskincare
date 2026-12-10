<?php

/* -------------------
   Blocks a store-scoped route unless the user is actively assigned to
   that store (su_store_users), or is super_admin / admin, who can act
   on any store. Expects a {store} route parameter holding the store id.
------------------- */

namespace App\Http\Middleware;

use App\Models\Store\StoreUser;
use Closure;
use Illuminate\Http\Request;

class EnsureStoreAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        if ($user->isSuperAdmin() || $user->hasRole('admin')) {
            return $next($request);
        }

        // Route-model binding runs before this middleware, so {store} is a
        // Store model on routes whose controller type-hints Store $store
        // (e.g. Pos\RegisterController) and a plain id string elsewhere.
        // Normalise it, otherwise the membership query below never matches.
        $storeId = $request->route('store');

        if ($storeId instanceof \Illuminate\Database\Eloquent\Model) {
            $storeId = $storeId->getKey();
        }

        if (! $storeId) {
            abort(403, 'No store specified.');
        }

        $hasAccess = StoreUser::where('store_id', $storeId)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->exists();

        if (! $hasAccess) {
            abort(403, 'You are not assigned to this store.');
        }

        return $next($request);
    }
}