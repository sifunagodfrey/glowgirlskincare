<?php

/* -------------------
   Per-store permission checks. su_user_roles only holds global roles,
   so User::hasPermission() cannot see store_manager / cashier
   permissions, which live per store on su_store_users.
   This trait resolves them: super_admin and admin always pass, anyone
   else needs an active assignment to the store whose role carries the
   permission slug.
------------------- */

namespace App\Http\Controllers\Traits;

use App\Models\Store\StoreUser;
use App\Models\Store\Store;

trait AuthorizesStoreActions
{
    // ---------------
    // True for super_admin and admin
    // ---------------
    protected function isOwner(): bool
    {
        $user = auth()->user();

        return $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
    }

    // ---------------
    // Does the current user hold this permission at this store?
    // ---------------
    protected function storeCan(string $slug, int|string $storeId): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        // Same lookup the sidebars use (@storecan), so UI and access agree.
        return \App\Support\StorePermissions::can($slug, $storeId, $user);
    }

    // ---------------
    // Abort with 403 unless the user holds any of the permissions
    // ---------------
    protected function authorizeStore(string|array $slugs, int|string $storeId): void
    {
        foreach ((array) $slugs as $slug) {
            if ($this->storeCan($slug, $storeId)) {
                return;
            }
        }

        abort(403, 'You do not have permission to do this at this store.');
    }

    protected function authorizeStoreAccess(Store $store, string $permission): void
    {
        $this->authorizeStore($permission, $store->id);
    }
}