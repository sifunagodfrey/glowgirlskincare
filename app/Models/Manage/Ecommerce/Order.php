<?php

namespace App\Models\Manage\Ecommerce;

use App\Models\Payment\PaymentTransaction;
use App\Models\Store\RegisterSession;
use App\Models\Store\SalesAgent;
use App\Models\Store\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $table = 'su_orders';
    protected $guarded = [];

    // ---------------
    // Attribute Casting
    // ---------------
    protected function casts(): array
    {
        return [
            'total'            => 'decimal:2',
            'shipping_cost'    => 'decimal:2',
            'discount'         => 'decimal:2',
            'amount_tendered'  => 'decimal:2',
            'change_given'     => 'decimal:2',
            'exchange_rate'    => 'decimal:4',
            'stock_deducted'   => 'integer',
            'requested_at'     => 'datetime',
            'approved_at'      => 'datetime',
            'created_at'       => 'datetime',
            'updated_at'       => 'datetime',
        ];
    }

    // ---------------
    // Existing relationships
    // ---------------
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function paymentTransactions()
    {
        return $this->hasMany(PaymentTransaction::class, 'order_id');
    }

    // ---------------
    // POS / agent relationships
    // ---------------

    // Store where the sale happened (POS) or that was assigned to fulfil
    // an online order. For POS sales, store_id and fulfilment_store_id
    // are the same; for online orders, only fulfilment_store_id is set.
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function fulfilmentStore()
    {
        return $this->belongsTo(Store::class, 'fulfilment_store_id');
    }

    public function registerSession()
    {
        return $this->belongsTo(RegisterSession::class, 'register_session_id');
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function agent()
    {
        return $this->belongsTo(SalesAgent::class, 'agent_id');
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // ---------------
    // Status history timeline
    // ---------------
    public function statusHistory()
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id');
    }

    // ---------------
    // Scopes
    // ---------------
    public function scopePos($query)
    {
        return $query->where('channel', 'pos');
    }

    public function scopeChannel($query, string $channel)
    {
        return $query->where('channel', $channel);
    }

    public function scopePendingApproval($query)
    {
        return $query->whereNotNull('requested_at')->whereNull('approved_by');
    }
}