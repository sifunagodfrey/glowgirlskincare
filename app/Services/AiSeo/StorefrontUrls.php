<?php

namespace App\Services\AiSeo;

final class StorefrontUrls
{
    public static function path(string $path): string
    {
        $base = self::basePath();

        return $base.self::withoutBase($path);
    }

    public static function withoutBase(string $path): string
    {
        $base = self::basePath();
        if ($base !== '' && ($path === $base || str_starts_with($path, $base.'/'))) {
            return substr($path, strlen($base)) ?: '/';
        }

        return '/'.ltrim($path, '/');
    }

    public static function absolute(string $path): string
    {
        return rtrim((string) config('app.url'), '/').self::withoutBase($path);
    }

    private static function basePath(): string
    {
        $configured = parse_url((string) config('app.url'), PHP_URL_PATH);

        return is_string($configured) && trim($configured, '/') !== '' ? '/'.trim($configured, '/') : '';
    }
}
