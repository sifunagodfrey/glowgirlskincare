<?php

/* -------------------
   Stock quantity for one product (or variant) at one store. This is the
   real source of truth for stock; su_products.stock_quantity and
   su_product_variants.stock_quantity become cached totals derived from
   this table by StockService (see su_stores.counts_toward_online).
------------------- */

namespace App\Models\Store;

use App\Models\Manage\Products\Product;
use App\Models\Manage\Products\ProductVariant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreStock extends Model
{
    use HasFactory;

    protected $table = 'su_store_stock';

    protected $guarded = [];

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'quantity'          => 'integer',
            'reserved_quantity' => 'integer',
            'reorder_level'     => 'integer',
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

    // --------------- Accessors ---------------
    public function getAvailableQuantityAttribute(): int
    {
        return max(0, (int) $this->quantity - (int) $this->reserved_quantity);
    }

    // --------------- Scopes ---------------
    public function scopeAtStore($query, int $storeId)
    {
        return $query->where('store_id', $storeId);
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('quantity', '<=', 'reorder_level');
    }
}
