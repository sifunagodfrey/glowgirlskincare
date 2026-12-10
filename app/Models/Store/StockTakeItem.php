<?php

/* -------------------
   One counted line of a stock take. system_quantity is the snapshot
   taken when the count started; variance = counted_quantity minus
   system_quantity (negative = missing stock). Uncounted lines keep
   counted_quantity and variance NULL and are ignored on approval.
------------------- */

namespace App\Models\Store;

use App\Models\Manage\Products\Product;
use App\Models\Manage\Products\ProductVariant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTakeItem extends Model
{
    use HasFactory;

    protected $table = 'su_stock_take_items';

    protected $guarded = [];

    public $timestamps = false;

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'system_quantity'  => 'integer',
            'counted_quantity' => 'integer',
            'variance'         => 'integer',
        ];
    }

    // --------------- Relationships ---------------
    public function stockTake()
    {
        return $this->belongsTo(StockTake::class, 'stock_take_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
