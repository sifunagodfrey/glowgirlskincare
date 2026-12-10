<?php

namespace App\Services\AiSeo;

final class ProductMetaTitle
{
    public const PROMPT_VERSION = 'product-meta-title-v2';

    public static function clean(string $title): string
    {
        $storeNames = array_filter([
            trim((string) config('app.name')), 'Glowgirl Skincare Kenya', 'Glowgirl Skincare Kenya', 'Glowgirl Skincare Kenya', '[Store]',
        ]);
        $store = implode('|', array_map(fn (string $name) => preg_quote($name, '~'), $storeNames));
        $separator = '(?:\||[\x{2013}\x{2014}]|\s+-)\s*';
        $patterns = [
            '~(?:^|'.$separator.')(?:'.$store.')\s*$~iu',
            '~(?:^|[\s|\x{2013}\x{2014}]|\s+-)(?:in\s+)?Kenya\s*$~iu',
            '~(?:^|\s)(?:Glowgirl Skincare Kenya(?: Kenya)?|Glowgirl Skincare Kenya|\[Store\])\s*$~iu',
        ];
        $title = trim($title);
        do {
            $previous = $title;
            $title = trim(preg_replace($patterns, '', $title) ?? $title);
            if ($title !== $previous) {
                $title = trim(preg_replace('~[\s|\x{2013}\x{2014}-]+$~u', '', $title) ?? $title);
            }
        } while ($title !== $previous);

        return $title;
    }

    public static function forProduct(?string $title, string $name): string
    {
        $title = self::clean($title ?? '');
        $fallback = self::clean($name);

        return $title !== '' ? $title : ($fallback !== '' ? $fallback : trim($name));
    }
}
