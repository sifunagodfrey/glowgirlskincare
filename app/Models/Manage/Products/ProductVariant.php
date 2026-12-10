<?php

namespace App\Models\Manage\Products;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductVariant extends Model
{
    use HasFactory;

    protected $table = 'su_product_variants';

    protected $guarded = [];

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'price'          => 'decimal:2',
            'sale_price'     => 'decimal:2',
            'cost_price'     => 'decimal:2',
            'stock_quantity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => \App\Services\StorefrontCatalogCache::invalidate());
        static::deleted(fn () => \App\Services\StorefrontCatalogCache::invalidate());
    }

    public function getAdminVariantLabelAttribute(): string
    {
        $label = $this->variantAttributes->sortBy('attribute_id')
            ->filter(fn ($link) => $link->attribute && $link->attributeValue)
            ->map(function ($link) {
                $name = $link->attribute->name;
                $value = $link->attributeValue->value;

                return strcasecmp($name, 'Memory') === 0 ? "$name $value" : "$value $name";
            })->implode(' / ');

        return $label !== '' ? $label : ($this->variant_code ?: '#' . $this->id);
    }

    public function getStorefrontVariantLabelAttribute(): ?string
    {
        [$colors, $options] = $this->variantAttributes
            ->filter(fn ($link) => trim((string) $link->attributeValue?->value) !== '')
            ->partition(fn ($link) => preg_match('/colou?r/i', $link->attribute?->name ?? ''));

        $label = $colors->map(fn ($link) => 'Color: ' . $link->attributeValue->value)
            ->concat($options->map(fn ($link) => $link->attributeValue->value))
            ->implode(' / ');

        return $label !== '' ? $label : ($this->variant_code ?: null);
    }

    public function getStorefrontImageUrlAttribute(): ?string
    {
        $path = $this->image;
        if (!$path) {
            return null;
        }

        if (str_starts_with($path, 'uploads/') || str_starts_with($path, 'storage/')) {
            return asset($path);
        }

        return asset(str_starts_with($path, 'products/') ? 'storage/' . $path : 'uploads/products/images/' . $path);
    }

    // --------------- Relationships ---------------
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variantAttributes()
    {
        return $this->hasMany(ProductVariantAttribute::class, 'variant_id');
    }

    public function attributeValues()
    {
        return $this->belongsToMany(
            ProductAttributeValue::class,
            'su_product_variant_attributes',
            'variant_id',
            'attribute_value_id'
        );
    }

    public function media()
    {
        return $this->hasMany(Media::class, 'variant_id');
    }

    // ---------------
    // Relation: one row per store carrying this specific variant.
    // Mirrors Product::storeStockRows() so variant pickers can be scoped
    // to products actually on a store.
    // ---------------
    public function storeStockRows()
    {
        return $this->hasMany(\App\Models\Store\StoreStock::class, 'variant_id');
    }
}
