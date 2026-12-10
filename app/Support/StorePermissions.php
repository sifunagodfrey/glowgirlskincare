<?php

/* -------------------
   One place that answers "can this user do X at this store?".
   Used by the Blade @storecan directive (sidebars, dashboard cards) and
   by the AuthorizesStoreActions trait (controllers), so what a role
   sees is always exactly what it is allowed to do.

   super_admin and admin always pass. Everyone else needs an ACTIVE
   assignment to the store (su_store_users) whose role carries the
   permission slug (su_role_permissions). Slugs are loaded once per
   request and never cached across requests, so a change saved on the
   Permission Management page applies on the user's very next page load.
------------------- */

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class StorePermissions
{
    /** @var array<string, array<int, string>> */
    private static array $cache = [];

    // ---------------
    // True for super_admin and admin
    // ---------------
    public static function isOwner(?User $user = null): bool
    {
        $user ??= auth()->user();

        return $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
    }

    // ---------------
    // Permission slugs the user holds at one store
    // ---------------
    public static function slugs(int|string $storeId, ?User $user = null): array
    {
        $user ??= auth()->user();

        if (! $user) {
            return [];
        }

        $key = $user->id . '|' . $storeId;

        return self::$cache[$key] ??= DB::table('su_store_users as su')
            ->join('su_role_permissions as rp', 'rp.role_id', '=', 'su.role_id')
            ->join('su_permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('su.store_id', $storeId)
            ->where('su.user_id', $user->id)
            ->where('su.is_active', true)
            ->pluck('p.slug')
            ->unique()
            ->values()
            ->all();
    }

    // ---------------
    // Does the user hold ANY of these permissions at this store?
    // ---------------
    public static function can(string|array $slugs, int|string $storeId, ?User $user = null): bool
    {
        $user ??= auth()->user();

        if (! $user) {
            return false;
        }

        if (self::isOwner($user)) {
            return true;
        }

        return count(array_intersect((array) $slugs, self::slugs($storeId, $user))) > 0;
    }

    // ---------------
    // Forget loaded slugs (tests, long-running workers)
    // ---------------
    public static function flush(): void
    {
        self::$cache = [];
    }
}