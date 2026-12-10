<?php

namespace App\Models\Store;

use App\Models\Manage\Ecommerce\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HeldSale extends Model
{
    protected $table = 'su_held_sales';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'items'           => 'array',
            'subtotal'        => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total'           => 'decimal:2',
            'held_at'         => 'datetime',
            'resumed_at'      => 'datetime',
        ];
    }

    public function store()           { return $this->belongsTo(Store::class, 'store_id'); }
    public function registerSession() { return $this->belongsTo(RegisterSession::class, 'register_session_id'); }
    public function user()            { return $this->belongsTo(User::class, 'user_id'); }
    public function resumedOrder()    { return $this->belongsTo(Order::class, 'resumed_order_id'); }

    public function scopeHeld($q)   { return $q->where('status', 'held'); }

    // ---------------
    // Per-store, per-day reference, e.g. MSA-4A38-HOLD-20261004-0001
    // ---------------
    public static function generateReference(Store $store): string
    {
        $prefix = $store->code . '-HOLD-' . now()->format('Ymd') . '-';

        $last = static::where('reference', 'like', $prefix . '%')
            ->orderByDesc('reference')
            ->value('reference');

        $seq = 1;
        if ($last) {
            $tail = substr($last, strlen($prefix));
            if (ctype_digit($tail)) {
                $seq = (int) $tail + 1;
            }
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}