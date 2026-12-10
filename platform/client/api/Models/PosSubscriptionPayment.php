<?php

namespace App\Models\Manage\Pos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PosSubscriptionPayment
 *
 * Table: isk_pos_subscription_payments
 *
 * Payment records linked to a POS subscription.
 * Used in the seller subscription detail page.
 */
class PosSubscriptionPayment extends Model
{
    protected $table      = 'isk_pos_subscription_payments';
    protected $primaryKey = 'id';
    public    $timestamps = true;

    protected $casts = [
        'amount'     => 'float',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(PosSubscription::class, 'subscription_id');
    }
}
