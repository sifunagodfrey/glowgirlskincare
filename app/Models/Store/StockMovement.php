<?php

/* -------------------
   Audit ledger. One row for every stock change, written by
   StoreStockService and never edited or deleted afterwards. Exactly one
   of store_id / agent_id is set on each row.
------------------- */

namespace App\Models\Store;

use App\Models\Manage\Products\Product;
use App\Models\Manage\Products\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use HasFactory;

    protected $table = 'su_stock_movements';

    protected $guarded = [];

    // Insert-only ledger: no updated_at column, and no row should ever
    // be updated once written.
    const UPDATED_AT = null;

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'quantity_change'  => 'integer',
            'quantity_before'  => 'integer',
            'quantity_after'   => 'integer',
            'created_at'       => 'datetime',
        ];
    }

    // --------------- Relationships ---------------
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // --------------- Scopes ---------------
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeAtStore($query, int $storeId)
    {
        return $query->where('store_id', $storeId);
    }
}
