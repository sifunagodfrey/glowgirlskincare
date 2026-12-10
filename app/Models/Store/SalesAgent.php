<?php

/* -------------------
   A roaming seller with no fixed store, selling out of carried stock.
   Minimal model for now - just enough for RegisterSession's agent_id
   relation to resolve. Agent creation/management and their stock
   (su_agent_stock) are still on the "still to do" list.
------------------- */

namespace App\Models\Store;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesAgent extends Model
{
    use HasFactory;

    protected $table = 'su_sales_agents';

    protected $guarded = [];

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    // --------------- Relationships ---------------
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function homeStore()
    {
        return $this->belongsTo(Store::class, 'home_store_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function registerSessions()
    {
        return $this->hasMany(RegisterSession::class, 'agent_id');
    }

    // --------------- Scopes ---------------
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
