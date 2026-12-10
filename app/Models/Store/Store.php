<?php

/* -------------------
   A physical retail store, in Kenya or Uganda. Created and managed only
   by super_admin. Its country decides currency, payment methods and
   which online-flagged stores fulfil orders for that country.
------------------- */

namespace App\Models\Store;

use App\Models\Manage\Shipping\County;
use App\Models\Manage\Shipping\Town;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    use HasFactory;

    protected $table = 'su_stores';

    protected $guarded = [];

    // ---------------
    // Every new store starts with every existing product assigned to it
    // (su_product_store). Done on the model so it also covers seeders,
    // imports and any other code that creates a store. INSERT IGNORE
    // makes it safe to run twice.
    // ---------------
    protected static function booted(): void
    {
        static::created(function (Store $store) {
            \Illuminate\Support\Facades\DB::statement(
                'INSERT IGNORE INTO su_product_store (product_id, store_id, created_at, updated_at) ' .
                'SELECT id, ?, NOW(), NOW() FROM su_products',
                [$store->id]
            );
        });
    }

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'latitude'             => 'decimal:7',
            'longitude'            => 'decimal:7',
            'counts_toward_online' => 'boolean',
        ];
    }

    // --------------- Relationships ---------------
    public function county()
    {
        return $this->belongsTo(County::class, 'county_id');
    }

    public function town()
    {
        return $this->belongsTo(Town::class, 'town_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function storeUsers()
    {
        return $this->hasMany(StoreUser::class, 'store_id');
    }

    public function staff()
    {
        return $this->belongsToMany(User::class, 'su_store_users', 'store_id', 'user_id')
            ->withPivot(['role_id', 'is_active'])
            ->withTimestamps();
    }

    public function registers()
    {
        return $this->hasMany(Register::class, 'store_id');
    }

    public function stock()
    {
        return $this->hasMany(StoreStock::class, 'store_id');
    }

    // --------------- Scopes ---------------
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeCountsTowardOnline($query)
    {
        return $query->where('counts_toward_online', true);
    }

    public function scopeInCountry($query, string $country)
    {
        return $query->where('country', $country);
    }

    // --------------- Helpers ---------------
    // currency is a stored column (set from country when the store is
    // created), kept here as a fallback in case it is ever left blank.
    public function resolveCurrency(): string
    {
        return $this->currency ?: ($this->country === 'uganda' ? 'UGX' : 'KES');
    }
}