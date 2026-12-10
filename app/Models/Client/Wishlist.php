<?php

namespace App\Models\Client;

use App\Models\Manage\Products\Product;
use App\Models\Manage\Products\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Wishlist extends Model
{
    // ---------------
    // Table & Timestamps
    // ---------------
    protected $table = 'su_wishlists';

    const UPDATED_AT = null;

    // ---------------
    // Mass Assignable
    // ---------------
    protected $fillable = [
        'user_id',
        'product_id',
        'variant_id',
    ];

    // ---------------
    // Relationships
    // ---------------
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public static function removeForCartItem(int $userId, int $productId, ?int $variantId): void
    {
        static::where('user_id', $userId)
            ->where('product_id', $productId)
            ->where(fn ($query) => $query->where('variant_id', $variantId)->orWhereNull('variant_id'))
            ->delete();
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
