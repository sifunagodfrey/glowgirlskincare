<?php

namespace App\Services\AiSeo;

final class StoreWriting
{
    public const INSTRUCTIONS = 'Write for Glowgirl Skincare Kenya. Use retailer sources only for confirmed product facts. Do not name competing shops, copy promotions, or include external links. Manufacturer names are allowed. Use only editorial links provided by the storefront after generation.';

    public static function issues(string $text): array
    {
        return preg_match('~\b(?:phone[\s-]*place(?:\s+kenya)?|jumia|avechi|phone[\s-]*soko|lipa\s+pole\s+pole|lipa\s+polepole|(?:www\.)?glowgirl\.com|https?://|www\.)~iu', $text)
            ? ['Remove external URLs, competing shops, and financing promotions.'] : [];
    }

    public static function scoreIssues(array $report, array $fields, array $excluded = []): array
    {
        $issues = [];
        foreach (array_intersect_key($report['groups'], array_flip($fields)) as $field => $group) {
            foreach ($group['checks'] as $check) {
                if (!in_array($check['state'], ['passed', 'not_applicable'], true) && !in_array($check['key'], $excluded, true)) {
                    $issues[] = ucfirst(str_replace('_', ' ', $field)).' — '.$check['label']
                        .(isset($check['measurement']) ? ' ('.$check['measurement'].')' : '');
                }
            }
        }

        return $issues;
    }
}
