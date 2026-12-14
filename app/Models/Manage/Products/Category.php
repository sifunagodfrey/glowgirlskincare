<?php

namespace App\Models\Manage\Products;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;

    protected $table = 'su_product_categories';

    public $timestamps = false;
    protected $guarded = [];

    // ---------------
    // Casts
    // ---------------
    protected $casts = [
        'is_default' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Services\StorefrontCatalogCache::invalidate());
        static::deleted(fn () => \App\Services\StorefrontCatalogCache::invalidate());
    }

    // --------------- Relationships ---------------
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    public function catalogProducts()
    {
        return $this->belongsToMany(Product::class, 'su_product_category', 'category_id', 'product_id');
    }

    // Plain-text meta description (max ~155 chars) built from the rich description
    public function getMetaDescriptionAttribute(): string
    {
        $text = preg_replace('/<[^>]+>/', ' ', (string) $this->description);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        return $text !== ''
            ? Str::limit($text, 155, '…')
            : 'Shop ' . $this->name . ' in Kenya at Glowgirl Skincare. Browse best sellers online or message us on WhatsApp to order.';
    }

    // Absolute URL for og:image, from the featured image
    public function getMetaImageUrlAttribute(): string
    {
        if (! $this->featured_image) {
            return \App\Models\Core\Setting::siteBranding()['logo_main'];
        }

        return str_starts_with($this->featured_image, 'uploads/')
            ? asset($this->featured_image)
            : asset('categories/featured/' . $this->featured_image);
    }
}