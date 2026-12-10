<?php

namespace App\Models\Manage\Pos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PosSession
 *
 * Table: isk_pos_sessions
 *
 * Key columns:
 *   vendor_id, subscription_id, terminal_label, cashier_user_id
 *   opening_float, closing_cash
 *   total_cash_sales, total_mpesa_sales, total_orders, total_items_sold
 *   status: open | closed | suspended
 *   opened_at, closed_at
 */
class PosSession extends Model
{
    protected $table      = 'isk_pos_sessions';
    protected $primaryKey = 'id';
    public    $timestamps = true;

    protected $casts = [
        'opened_at'         => 'datetime',
        'closed_at'         => 'datetime',
        'created_at'        => 'datetime',
        'updated_at'        => 'datetime',
        'opening_float'     => 'float',
        'closing_cash'      => 'float',
        'total_cash_sales'  => 'float',
        'total_mpesa_sales' => 'float',
        'total_orders'      => 'integer',
        'total_items_sold'  => 'integer',
    ];

    // ── Relations ──────────────────────────────────────────────────────────────

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(PosSubscription::class, 'subscription_id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Total revenue (cash + M-Pesa) for this session.
     */
    public function totalSales(): float
    {
        return (float) $this->total_cash_sales + (float) $this->total_mpesa_sales;
    }

    /**
     * Cash variance at close: closing_cash - (opening_float + cash_sales).
     * Returns null if session has not been closed yet.
     */
    public function cashVariance(): ?float
    {
        if ($this->closing_cash === null) {
            return null;
        }

        $expected = $this->opening_float + $this->total_cash_sales;
        return $this->closing_cash - $expected;
    }
}
