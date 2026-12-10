<?php

/* -------------------
   Banner model mapped to su_banners. Stores the homepage hero slides:
   image, optional link, display order and active state.
------------------- */

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $table = 'su_banners';

    protected $guarded = [];

    // --------------- Attribute Casting ---------------
    protected function casts(): array
    {
        return [
            'position'   => 'integer',
            'is_active'  => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => \App\Services\StorefrontCatalogCache::invalidate());
        static::deleted(fn () => \App\Services\StorefrontCatalogCache::invalidate());
    }

    // --------------- Scope: active slides in display order ---------------
    public function scopeActiveOrdered($query)
    {
        return $query->where('is_active', true)->orderBy('position')->orderBy('id');
    }

    // --------------- Resolved public image URL ---------------
    public function getImageUrlAttribute(): string
    {
        $image = trim(str_replace('\\', '/', (string) $this->image));

        if ($image === '') {
            return '';
        }

        // Allow any older fully-qualified URL, without altering it.
        if (preg_match('~^https?://~i', $image)) {
            return $image;
        }

        // XAMPP installations may serve public assets below the project folder.
        // Both older uploads/... and newer public/uploads/... database paths
        // must resolve to the same browser-facing public directory.
        $image = ltrim($image, '/');
        if (str_starts_with($image, 'public/')) {
            return url($image);
        }
        if (str_starts_with($image, 'uploads/') || str_starts_with($image, 'storage/')) {
            return url('public/' . $image);
        }

        // Seeded banner image filenames live in public/images.
        if (str_starts_with($image, 'images/')) {
            return url('public/' . $image);
        }
        return url('public/images/' . $image);
    }
}
