<?php

/* -------------------
   A manual stock correction (damaged, expired, lost, found, correction,
   other). It only changes stock once approved: approved_by is NULL while
   pending. Approval writes the su_stock_movements row via
   StoreStockService. Rows are never deleted.
------------------- */

namespace App\Models\Store;

use App\Models\Manage\Products\Product;
use App\Models\Manage\Products\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    use HasFactory;

    protected $table = 'su_stock_adjustments';

    protected $guarded = [];

    // Only created_at exists on this table.
    const UPDATED_AT = null;

    public const REASONS = ['damaged', 'expired', 'lost', 'found', 'correction', 'other'];

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'quantity_change' => 'integer',
            'created_at'      => 'datetime',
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

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // --------------- Scopes ---------------
    public function scopePending($query)
    {
        return $query->whereNull('approved_by');
    }

    public function scopeApproved($query)
    {
        return $query->whereNotNull('approved_by');
    }

    // --------------- Helpers ---------------
    public function isApproved(): bool
    {
        return $this->approved_by !== null;
    }
}
