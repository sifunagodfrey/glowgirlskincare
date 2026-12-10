<?php

/* -------------------
   Stock take header: a physical count compared with system stock for
   one store. Flow: counting -> submitted -> approved (or cancelled).
   Approval turns each line's variance into a stock_take movement.
------------------- */

namespace App\Models\Store;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTake extends Model
{
    use HasFactory;

    protected $table = 'su_stock_takes';

    protected $guarded = [];

    public $timestamps = false;

    public const STATUSES = ['draft', 'counting', 'submitted', 'approved', 'cancelled'];

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'started_at'   => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at'  => 'datetime',
        ];
    }

    // --------------- Relationships ---------------
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function starter()
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items()
    {
        return $this->hasMany(StockTakeItem::class, 'stock_take_id');
    }

    // --------------- Scopes ---------------
    // A store can only have one unfinished stock take at a time.
    public function scopeOpen($query)
    {
        return $query->whereIn('status', ['draft', 'counting', 'submitted']);
    }

    // --------------- Helpers ---------------
    public function isCounting(): bool
    {
        return in_array($this->status, ['draft', 'counting'], true);
    }
}
