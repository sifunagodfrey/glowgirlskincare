<?php

namespace App\Models\Manage\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ContactMessage extends Model
{
    use HasFactory;

    protected $table = 'su_contact_messages';

    public $timestamps = false;

    protected $guarded = [];

    // ---------------
    // The table stores first_name / last_name; expose a combined name
    // ---------------
    public function getNameAttribute(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
    }
}