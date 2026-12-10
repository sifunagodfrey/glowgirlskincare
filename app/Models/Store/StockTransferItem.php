<?php

/* -------------------
   One line of a stock transfer.
------------------- */

namespace App\Models\Store;

use App\Models\Manage\Products\Product;
use App\Models\Manage\Products\ProductVariant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTransferItem extends Model
{
    use HasFactory;

    protected $table = 'su_stock_transfer_items';

    protected $guarded = [];

    public $timestamps = false;

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    // --------------- Relationships ---------------
    public function transfer()
    {
        return $this->belongsTo(StockTransfer::class, 'transfer_id');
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