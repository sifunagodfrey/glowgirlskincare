<?php

/* -------------------
   Staff assigned to a store, with a role per store (a cashier can be
   assigned to several stores with the same or different roles). Global
   roles (super_admin, admin, customer) stay on su_user_roles; POS roles
   (store_manager, cashier) are assigned here, per store.
------------------- */

namespace App\Models\Store;

use App\Models\User;
use App\Models\Users\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreUser extends Model
{
    use HasFactory;

    protected $table = 'su_store_users';

    protected $guarded = [];

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // --------------- Relationships ---------------
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function role()
    {
        return $this->belongsTo(UserRole::class, 'role_id');
    }

    // --------------- Scopes ---------------
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}



