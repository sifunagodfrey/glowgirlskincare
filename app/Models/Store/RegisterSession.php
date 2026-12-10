<?php

namespace App\Models\Store;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// ---------------
// RegisterSession - one till session per register. A cashier or agent
// opens it with a starting float. expected_cash and expected_mpesa are
// derived from payments against orders in the session. Close captures
// declared cash and stores the variance. Never deleted.
// ---------------
class RegisterSession extends Model
{
    protected $table = 'su_register_sessions';

    protected $fillable = [
        'register_id',
        'store_id',
        'user_id',
        'agent_id',
        'opened_at',
        'closed_at',
        'closed_by',
        'opening_float',
        'declared_cash',
        'cash_variance',
        'sales_count',
        'sales_total',
        'status',
        'notes',
    ];

    public $timestamps = false;
    
    protected $casts = [
        'opened_at'     => 'datetime',
        'closed_at'     => 'datetime',
        'opening_float' => 'decimal:2',
        'declared_cash' => 'decimal:2',
        'cash_variance' => 'decimal:2',
        'sales_total'   => 'decimal:2',
    ];

    public const STATUS_OPEN   = 'open';
    public const STATUS_CLOSED = 'closed';

    public function register(): BelongsTo
    {
        return $this->belongsTo(Register::class, 'register_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function scopeOpen($q)
    {
        return $q->where('status', self::STATUS_OPEN);
    }

    public function scopeClosed($q)
    {
        return $q->where('status', self::STATUS_CLOSED);
    }

    public function scopeForRegister($q, int $registerId)
    {
        return $q->where('register_id', $registerId);
    }

    public function scopeForUser($q, int $userId)
    {
        return $q->where('user_id', $userId);
    }

    public function scopeForStore($q, int $storeId)
    {
        return $q->where('store_id', $storeId);
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }
}