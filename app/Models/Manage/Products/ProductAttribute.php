<?php

namespace App\Models\Manage\Products;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductAttribute extends Model
{
    use HasFactory;

    protected $table = 'su_product_attributes';

    protected $guarded = [];

    public $timestamps = false;

    protected static function booted(): void
    {
        static::saved(fn () => \App\Services\StorefrontCatalogCache::invalidate());
        static::deleted(fn () => \App\Services\StorefrontCatalogCache::invalidate());
    }

    // --------------- Relationships ---------------
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function values()
    {
        return $this->hasMany(ProductAttributeValue::class, 'attribute_id');
    }
}
