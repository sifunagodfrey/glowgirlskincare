<?php

/* -------------------
   Decides where a user lands after login.

     - super_admin / admin -> manage dashboard
     - customer            -> client dashboard
     - anyone else         -> storefront home
------------------- */

namespace App\Services;

use App\Models\User;

class DashboardRouter
{
    // ---------------
    // Route NAME for the user's role
    // ---------------
    public function routeFor(User $user): string
    {
        $user->loadMissing('role');
        $slug = $user->role?->slug;

        return match ($slug) {
            'super_admin', 'admin' => 'manage.dashboard.index',
            'customer'             => 'client.dashboard',
            default                => 'frontend.home',
        };
    }

    // ---------------
    // Final URL to send the user to after login
    // ---------------
    public function redirectUrlFor(User $user): string
    {
        return route($this->routeFor($user));
    }
}
