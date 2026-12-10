<?php

namespace App\Services\AiSeo;

use App\Models\Manage\Products\Product;
use DOMDocument;
use DOMXPath;

final class ProductSpecifications
{
    public function rows(Product $product): array
    {
        $rows = [];
        foreach ($product->specifications ?? [] as $key => $row) {
            if (is_scalar($row) && is_string($key)) {
                $row = ['name' => $key, 'value' => $row];
            }
            if (!is_array($row)) {
                continue;
            }
            $this->add($rows, $row['name'] ?? null, $row['value'] ?? null);
        }

        $description = $product->detailed_description ?? '';
        if (stripos($description, '<table') !== false) {
            $document = new DOMDocument;
            @$document->loadHTML('<?xml encoding="UTF-8">'.$description, LIBXML_NONET);
            foreach ((new DOMXPath($document))->query('//table/tr|//table/tbody/tr') as $row) {
                $label = $row->firstElementChild;
                $value = $label?->nextElementSibling;
                if ($label && $value?->tagName === 'td' && !$value->nextElementSibling
                    && $this->isSpecificationLabel($label->textContent)) {
                    $this->add($rows, $label->textContent, $value->textContent);
                }
            }
        }

        return array_values($rows);
    }

    public function missing(array $rows, array $required): array
    {
        $missing = [];
        foreach ($required as $rule) {
            $aliases = array_map($this->key(...), $rule['aliases']);
            $key = $this->key($rule['key']);
            $covered = false;
            foreach ($rows as $row) {
                $label = $this->key($row['name']);
                $value = $row['value'];
                $displayMatches = $key === 'display' && str_starts_with($label, 'display ');
                $chipsetMatches = in_array($key, ['chipset', 'processor'], true)
                    && in_array($label, ['performance', 'hardware', 'performance and hardware'], true)
                    && preg_match('/\b(snapdragon|dimensity|mediatek|helio|exynos|unisoc|chipset|processor|soc)\b/i', $value);
                $storageMatches = in_array($key, ['storage', 'internal storage', 'rom'], true)
                    && preg_match('/\b(storage|memory|rom)\b/u', $label)
                    && preg_match('/\b(?:internal|storage|rom|\d+(?:\.\d+)?\s*(?:tb|gb))\b/i', $value)
                    && (!str_contains(strtolower($value), 'ram') || preg_match('/\b(?:internal|storage|rom|(?:64|128|256|512|1024)\s*gb|\d+\s*tb)\b/i', $value));
                if (in_array($label, $aliases, true) || $displayMatches || $chipsetMatches || $storageMatches) {
                    $covered = true;
                    break;
                }
            }
            if (!$covered) {
                $missing[] = $rule['key'];
            }
        }

        return $missing;
    }

    public function merge(array $existing, array $proposed): array
    {
        $rows = [];
        foreach ([...$existing, ...$proposed] as $row) {
            $this->add($rows, $row['name'], $row['value']);
        }

        return array_values($rows);
    }

    private function add(array &$rows, mixed $label, mixed $value): void
    {
        if (!is_scalar($label) || !is_scalar($value)) {
            return;
        }
        $label = trim(strip_tags((string) $label));
        $value = trim(strip_tags((string) $value));
        if ($label === '' || $value === '' || preg_match('/^(?:n\/?a|unknown|none|tbd|not specified|[-–—]+)$/iuD', $value)) {
            return;
        }
        $rows[$this->key($label)] ??= ['name' => mb_substr($label, 0, 100), 'value' => mb_substr($value, 0, 500)];
    }

    public function isSpecificationLabel(string $value): bool
    {
        return (bool) preg_match('/\b(display|screen|performance|chipset|processor|soc|memory|ram|storage|rom|battery|camera|charging|dimensions|weight|connectivity|bluetooth|wifi|resolution|water resistance|operating system)\b/u', $this->key($value));
    }

    private function key(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? ''));
    }
}
