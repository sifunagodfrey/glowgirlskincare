<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Public catalog data only. Never store cart, wishlist, or account data here. */
final class StorefrontCatalogCache
{
    private const VERSION_KEY = 'glowgirl:catalog:version';

    public static function remember(string $section, array $arguments, int $seconds, \Closure $resolver): mixed
    {
        $version = Cache::rememberForever(self::VERSION_KEY, fn () => (string) Str::uuid());
        $key = 'glowgirl:catalog:' . hash('sha256', $version . ':' . $section . ':' . json_encode($arguments));
        return Cache::remember($key, now()->addSeconds($seconds), $resolver);
    }

    public static function invalidate(): void
    {
        // Versioned keys avoid cache-store-specific tags and race-prone global flushes.
        // Old entries expire automatically after their short TTL.
        Cache::forever(self::VERSION_KEY, (string) Str::uuid());
    }
}
