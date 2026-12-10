<?php

/* -------------------
   A till at a store. Most stores will have one, but this lets a busy
   store run more than one register at once, each with its own
   cash sessions.
------------------- */

namespace App\Models\Store;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Register extends Model
{
    use HasFactory;

    protected $table = 'su_registers';

    protected $guarded = [];

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // --------------- Relationships ---------------
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    // --------------- Scopes ---------------
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // ---------------
    // Registers with no open session right now. Used by every "open a
    // cash book" dropdown so a cash book that is already in use on
    // another shift is not offered.
    // ---------------
    public function scopeFree($query)
    {
        return $query->whereDoesntHave('sessions', fn ($q) => $q->where('status', RegisterSession::STATUS_OPEN));
    }

    public function sessions()
    {
        return $this->hasMany(RegisterSession::class, 'register_id');
    }
}