<?php
declare(strict_types=1);

function image_url(?string $path): ?string
{
    if (!$path) {
        return null;
    }

    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }

    // ---------------------------------------------------------------------
    // API-only helper — reads its own env var, not the website's ASSET_URL,
    // since the API's uploads/ are served without a /public/ segment while
    // the website's ASSET_URL intentionally includes /public/.
    // ---------------------------------------------------------------------
    $base = rtrim(
        $_ENV['API_ASSET_URL'] ?? 'https://isokoni.com',
        '/'
    );

    return $base . '/' . ltrim($path, '/');
}

