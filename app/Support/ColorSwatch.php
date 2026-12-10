<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ColorSwatch
{
    public const HEX_PATTERN = '/^#?(?:[0-9a-f]{3}|[0-9a-f]{6})$/iD';

    private const DEFAULTS = [
        'black' => '#111111', 'white' => '#F5F5F2', 'grey' => '#7A7876', 'gray' => '#7A7876',
        'silver' => '#C0C0C0', 'gold' => '#D4AF37', 'red' => '#C62828', 'blue' => '#1E56A0',
        'navy' => '#1F2A44', 'green' => '#00796B', 'olive' => '#6B7A3A', 'yellow' => '#F4C430',
        'orange' => '#EF7D22', 'pink' => '#E8A2B8', 'rose' => '#D9A0A8', 'purple' => '#6F4AA8',
        'violet' => '#B9A3B8', 'lilac' => '#C8A2C8', 'cocoa' => '#6D4C41', 'brown' => '#6D4C41',
        'beige' => '#D8C8AA', 'cream' => '#F1E8D0', 'latte' => '#C9A27E', 'ice' => '#D9E6EE',
        'teal' => '#00897B', 'hematite' => '#6E6E6E', 'graphite' => '#4A4A4A', 'titanium' => '#8D8F92',
    ];

    public static function isColorGroup(string $name): bool
    {
        return (bool) preg_match('/colou?r/i', $name);
    }

    public static function key(string $name): string
    {
        return mb_strtolower(trim($name));
    }

    public static function normalize(?string $value): ?string
    {
        $value = trim($value ?? '');
        if (!preg_match(self::HEX_PATTERN, $value)) {
            return null;
        }

        $hex = strtoupper(ltrim($value, '#'));
        if (strlen($hex) === 3) {
            $hex = preg_replace('/(.)/', '$1$1', $hex);
        }

        return '#' . $hex;
    }

    public static function resolve(string $name, ?string $configured = null): ?string
    {
        if ($override = self::normalize($configured)) {
            return $override;
        }

        $name = self::key($name);
        if (str_starts_with($name, '#') && ($hex = self::normalize($name))) {
            return $hex;
        }

        foreach (array_reverse(preg_split('/[^a-z]+/', $name, -1, PREG_SPLIT_NO_EMPTY)) as $word) {
            if (isset(self::DEFAULTS[$word])) {
                return self::DEFAULTS[$word];
            }
        }

        return null;
    }

    public static function configuredFor(string $group): Collection
    {
        $name = self::key($group);

        return DB::table('su_filter_options as fo')
            ->join('su_filter_groups as fg', 'fg.id', '=', 'fo.filter_group_id')
            ->whereIn(DB::raw('LOWER(TRIM(fg.name))'), array_unique([$name, 'color', 'colour']))
            ->whereNotNull('fo.swatch_hex')
            ->orderByRaw('CASE WHEN LOWER(TRIM(fg.name)) = ? THEN 0 ELSE 1 END', [$name])
            ->orderBy('fg.id')
            ->get(['fo.value', 'fo.swatch_hex'])
            ->unique(fn ($option) => self::key($option->value))
            ->mapWithKeys(fn ($option) => [self::key($option->value) => $option->swatch_hex]);
    }
}
