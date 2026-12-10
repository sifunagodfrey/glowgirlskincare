<?php

namespace App\Services\AiSeo;

use Illuminate\Support\Facades\DB;

final class ProductCopy
{
    public function __construct(private Rules $rules, private ContentHtml $html, private Scorecard $scorecard) {}

    public function criteria(?int $category): array
    {
        $rule = $this->rules->current('product', $category);

        return $rule ? json_decode($rule->criteria, true, 512, JSON_THROW_ON_ERROR) : [];
    }

    public function categoryProfiles(): array
    {
        return $this->rules->profiles()->where('content_type', 'product')->where('category_scope_id', '>', 0)
            ->mapWithKeys(fn ($row) => [
                $row->category_scope_id => json_decode($row->criteria, true, 512, JSON_THROW_ON_ERROR),
            ])->all();
    }

    public function examples(?int $category, array $fields)
    {
        return DB::table('su_ai_seo_examples')->where('is_active', true)->where('content_type', 'product')
            ->where(fn ($query) => $query->whereNull('category_id')->orWhere('category_id', $category))
            ->where(fn ($query) => $query->whereNull('field_key')->orWhereIn('field_key', $fields))
            ->orderByRaw('CASE WHEN category_id IS NULL THEN 1 ELSE 0 END')
            ->latest('id')->limit(4)->get();
    }

    public function targets(array $criteria, string $field): array
    {
        $targets = $criteria['parameters'][$field] ?? [];
        if ($field === 'detailed_description') {
            $targets['required_sections'] = array_map(
                fn ($section) => ucfirst(str_replace('_', ' ', trim($section))),
                $targets['required_sections'] ?? []
            );
        }

        return $targets;
    }

    public function generationText(string $text, string $field, string $name, array $targets): string
    {
        if (!in_array($field, ['short_description', 'meta_description'], true)) {
            return $text;
        }
        $name = trim($name);
        $words = preg_split('/[^\p{L}\p{N}]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $nameParts = [$words];
        $hasModelNumber = (bool) preg_match('/\p{N}/u', $name);
        $genericEnd = ['phone', 'smartphone', 'handset', 'tablet'];
        if ($hasModelNumber && count($words) > 2 && in_array(mb_strtolower($words[array_key_last($words)]), $genericEnd, true)) {
            $nameParts[] = array_slice($words, 0, -1);
        }
        if ($hasModelNumber && mb_strtolower($words[0] ?? '') === 'glowgirl') {
            foreach ($nameParts as $parts) {
                if (count($parts) > 2) {
                    $nameParts[] = array_slice($parts, 1);
                }
            }
        }
        foreach ($nameParts as $parts) {
            if (!$parts) {
                continue;
            }
            $pattern = implode('[^\p{L}\p{N}]+', array_map(fn ($part) => preg_quote($part, '~'), $parts));
            $suffix = '';
            if ($parts !== $words) {
                $suffix = '(?:\s+(?:phone|smartphone|handset|tablet))?'
                    .'(?!\s+(?:pro|plus|ultra|fusion|neo|lite|power|play|4g|5g|fold)\b)';
            }
            $updated = preg_replace_callback('~(?<![\p{L}\p{N}])'.$pattern.'(?![\p{L}\p{N}])'.$suffix.'~iu', fn () => $name, $text, 1, $matched);
            if ($matched) {
                $text = $updated ?? $text;
                break;
            }
        }

        $limit = $targets['max_characters'] ?? null;
        if ($field === 'meta_description' && $limit !== null && mb_strlen($text) > $limit) {
            $trimmed = rtrim($text, " .!?;:");
            if (mb_strlen($trimmed) <= $limit) {
                return $trimmed;
            }
            $parts = preg_split('/(?<=[.!?])\s+/u', $text) ?: [];
            if ($parts && mb_strlen($parts[0]) <= $limit && mb_strlen($parts[0]) >= ($targets['min_characters'] ?? 0)
                && $name !== '' && mb_stripos($parts[0], $name) !== false) {
                return $parts[0];
            }
        }

        return $text;
    }

    public function formatted(string $text, string $field, string $name = '', array $links = []): string
    {
        return $field === 'detailed_description'
            ? (new BlogArticleFormatter($this->html))->article($text, $links, count($links), $name)
            : $this->html->paragraphs($text);
    }

    public function checks(string $html, string $field, array $targets): array
    {
        $issues = [];
        $label = $field === 'short_description' ? 'Short description' : 'Long description';
        $words = preg_match_all("/[\p{L}\p{N}]+(?:[’'-][\p{L}\p{N}]+)*/u", $this->scorecard->plain($html));
        $minimum = $targets['min_words'] ?? 0;
        $maximum = $targets['max_words'] ?? PHP_INT_MAX;
        if ($words < $minimum || $words > $maximum) {
            $limit = $maximum === PHP_INT_MAX ? "at least $minimum" : "{$minimum}–{$maximum}";
            $issues[] = "$label has $words words. Aim for $limit words.";
        }
        if ($field === 'detailed_description') {
            $covered = $this->sections($html);
            foreach ($targets['required_sections'] ?? [] as $section) {
                if (!in_array($this->key($section), $covered, true)) {
                    $issues[] = "Add the “{$section}” section with a heading and useful text.";
                }
            }
        }

        return $issues;
    }

    public function sections(string $html): array
    {
        if ($html === '') {
            return [];
        }
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
        $sections = [];
        foreach ((new \DOMXPath($dom))->query('//h2|//h3|//h4') as $heading) {
            for ($next = $heading->nextElementSibling; $next; $next = $next->nextElementSibling) {
                if (preg_match('/^h[1-6]$/D', $next->tagName)) {
                    break;
                }
                if (preg_match('/[\p{L}\p{N}]/u', $next->textContent)) {
                    $sections[] = $this->key($heading->textContent);
                    break;
                }
            }
        }

        return array_unique($sections);
    }

    public function key(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? ''));
    }
}
