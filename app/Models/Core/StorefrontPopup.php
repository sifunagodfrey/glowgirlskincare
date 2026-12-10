<?php
namespace App\Models\Core;
use Illuminate\Database\Eloquent\Model;
class StorefrontPopup extends Model {
    protected $table='su_storefront_popups';
    protected $guarded=[];
    protected $casts=['is_active'=>'boolean'];
    public function getImageUrlAttribute(): ?string { return $this->image ? url($this->image) : null; }
}
