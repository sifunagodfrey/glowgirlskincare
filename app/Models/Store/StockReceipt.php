<?php

/* -------------------
   Stock received into a store from a supplier. Each line writes a
   receiving-type su_stock_movements row and adds to su_store_stock
   via StoreStockService. Only received_at exists on this table - no
   created_at or updated_at columns.
------------------- */

namespace App\Models\Store;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockReceipt extends Model
{
    use HasFactory;

    protected $table = 'su_stock_receipts';

    protected $guarded = [];

    // Only received_at exists on this table.
    public $timestamps = false;

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
        ];
    }

    // --------------- Relationships ---------------
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items()
    {
        return $this->hasMany(StockReceiptItem::class, 'receipt_id');
    }
}