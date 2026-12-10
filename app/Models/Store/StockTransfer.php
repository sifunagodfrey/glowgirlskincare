<?php

/* -------------------
   Stock sent by one location and confirmed by the receiving one. Either
   side can be a store or a roaming agent - exactly one "from" column and
   one "to" column is set on each row. Stock leaves the source when sent
   and lands at the destination when received.
------------------- */

namespace App\Models\Store;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTransfer extends Model
{
    use HasFactory;

    protected $table = 'su_stock_transfers';

    protected $guarded = [];

    public const STATUSES = ['pending', 'sent', 'received', 'cancelled'];

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'sent_at'     => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    // --------------- Relationships ---------------
    public function fromStore()
    {
        return $this->belongsTo(Store::class, 'from_store_id');
    }

    public function fromAgent()
    {
        return $this->belongsTo(SalesAgent::class, 'from_agent_id');
    }

    public function toStore()
    {
        return $this->belongsTo(Store::class, 'to_store_id');
    }

    public function toAgent()
    {
        return $this->belongsTo(SalesAgent::class, 'to_agent_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items()
    {
        return $this->hasMany(StockTransferItem::class, 'transfer_id');
    }

    // --------------- Scopes ---------------
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeSent($query)
    {
        return $query->where('status', 'sent');
    }

    // --------------- Helpers ---------------
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isSent(): bool
    {
        return $this->status === 'sent';
    }

    public function isReceived(): bool
    {
        return $this->status === 'received';
    }

    public function isFromAgent(): bool
    {
        return $this->from_agent_id !== null;
    }

    public function isToAgent(): bool
    {
        return $this->to_agent_id !== null;
    }
}