<?php

/* -------------------
   One received line of a stock receipt. cost_price stays on the line
   and does not update the product's cost price.
------------------- */

namespace App\Models\Store;

use App\Models\Manage\Products\Product;
use App\Models\Manage\Products\ProductVariant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockReceiptItem extends Model
{
    use HasFactory;

    protected $table = 'su_stock_receipt_items';

    protected $guarded = [];

    public $timestamps = false;

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'quantity'   => 'integer',
            'cost_price' => 'decimal:2',
        ];
    }

    // --------------- Relationships ---------------
    public function receipt()
    {
        return $this->belongsTo(StockReceipt::class, 'receipt_id');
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