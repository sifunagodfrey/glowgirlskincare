<?php

namespace App\Models\Store;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// ---------------
// Attendance - one open shift per user per store. Rows are closed by
// setting clock_out_at and status='closed'. Never deleted.
// ---------------
class Attendance extends Model
{
    protected $table = 'su_attendance';

    protected $fillable = [
        'user_id',
        'store_id',
        'clock_in_at',
        'clock_out_at',
        'status',
        'notes',
    ];

    public $timestamps = false;
    
    protected $casts = [
        'clock_in_at'  => 'datetime',
        'clock_out_at' => 'datetime',
    ];

    public const STATUS_OPEN   = 'open';
    public const STATUS_CLOSED = 'closed';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function scopeOpen($q)
    {
        return $q->where('status', self::STATUS_OPEN);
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