<?php

namespace App\Models\Manage\Products;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory;

    protected $table = 'su_products';

    protected $guarded = [];

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'is_variant'      => 'boolean',
            'is_active'       => 'boolean',
            'is_backorder'    => 'boolean',
            'is_vat_exempt'   => 'boolean',
            'price'           => 'decimal:2',
            'sale_price'      => 'decimal:2',
            'weight'          => 'decimal:2',
            'length'          => 'decimal:2',
            'width'           => 'decimal:2',
            'height'          => 'decimal:2',
            'specifications'  => 'array',
        ];
    }

    // ---------------
    // Every new product starts available at every store. The admin form
    // then overwrites this with the stores the admin actually ticked.
    // Doing it here also covers products created by imports or seeders.
    // ---------------
    protected static function booted(): void
    {
        static::saved(fn () => \App\Services\StorefrontCatalogCache::invalidate());
        static::deleted(fn () => \App\Services\StorefrontCatalogCache::invalidate());

        static::created(function (Product $product) {
            \Illuminate\Support\Facades\DB::statement(
                'INSERT IGNORE INTO su_product_store (product_id, store_id, created_at, updated_at) ' .
                'SELECT ?, id, NOW(), NOW() FROM su_stores',
                [$product->id]
            );
        });
    }

    // --------------- Relationships ---------------
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }



    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function label()
    {
        return $this->belongsTo(Label::class, 'label_id');
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class, 'product_id');
    }

    // ---------------
    // Relation: stock rows per (store, variant). The quantity column is
    // how many are on hand. Availability at a store is decided by
    // stores() / carriedAt(), not by whether a row exists here.
    // ---------------
    public function storeStockRows()
    {
        return $this->hasMany(\App\Models\Store\StoreStock::class, 'product_id');
    }

    // ---------------
    // Stores this product is available at (su_product_store). This, not
    // su_store_stock, decides whether a store sells the product.
    // ---------------
    public function stores()
    {
        return $this->belongsToMany(\App\Models\Store\Store::class, 'su_product_store', 'product_id', 'store_id')
            ->withTimestamps();
    }

    // ---------------
    // Scope: products available at one store.
    // ---------------
    public function scopeCarriedAt($query, int|string $storeId)
    {
        return $query->whereHas('stores', fn ($q) => $q->where('su_stores.id', $storeId));
    }

    public function attributes()
    {
        return $this->hasMany(ProductAttribute::class, 'product_id');
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class, 'product_id');
    }

    public function media()
    {
        return $this->hasMany(Media::class, 'product_id');
    }

    public function flashSale()
    {
        return $this->hasOne(FlashSale::class, 'product_id');
    }

    public function lowStockAlerts()
    {
        return $this->hasMany(\App\Models\Manage\Products\LowStockAlert::class, 'product_id');
    }

    public function scopeInCategories($query, $categoryIds)
    {
        $categoryIds = collect($categoryIds)->filter()->unique()->values()->all();

        return $query->where(fn ($product) => $product
            ->whereIn('su_products.category_id', $categoryIds)
            ->orWhereHas('categories', fn ($category) => $category->whereIn('su_product_categories.id', $categoryIds)));
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'su_product_category', 'product_id', 'category_id');
    }

    public function labels()
    {
        return $this->belongsToMany(Label::class, 'su_product_label', 'product_id', 'label_id');
    }

    // ---------------
    // Total stock across every store. Distinct from stock_quantity,
    // which the StoreStockService cache limits to online-flagged stores.
    // Used in the admin where "total" means "everything we physically
    // have anywhere".
    // ---------------
    public function businessStockTotal(): int
    {
        return (int) $this->storeStockRows()->sum('quantity');
    }

}


