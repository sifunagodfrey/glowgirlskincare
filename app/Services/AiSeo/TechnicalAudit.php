<?php

namespace App\Services\AiSeo;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\DB;

final class TechnicalAudit
{
    public function check(string $html, ?string $expected): array
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
        $xpath = new DOMXPath($dom);
        $canonical = [];
        foreach ($xpath->query('//link[@href]') as $link) {
            if (in_array('canonical', preg_split('/\s+/', strtolower($link->getAttribute('rel'))) ?: [], true)) {
                $canonical[] = trim($link->getAttribute('href'));
            }
        }
        $noindex = false;
        foreach ($xpath->query('//meta[@name][@content]') as $meta) {
            if (in_array(strtolower($meta->getAttribute('name')), ['robots','googlebot'], true)
                && preg_match('/\b(?:noindex|none)\b/i', $meta->getAttribute('content'))) {
                $noindex = true;
            }
        }
        $product = $hasJson = $badJson = false;
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $node) {
            $hasJson = true;
            $value = json_decode($node->textContent,true,40);
            if (!is_array($value)) {
                $badJson = true;
                continue;
            }
            foreach (array_is_list($value) ? $value : [$value,...(array)($value['@graph']??[])] as $candidate) {
                if (is_array($candidate) && in_array('Product',(array)($candidate['@type']??null),true)) {
                    $offer = $candidate['offers'] ?? null;
                    $product = filled($candidate['name']??null) && filled($candidate['image']??null)
                        && is_array($offer) && is_numeric($offer['price']??null) && filled($offer['priceCurrency']??null);
                }
            }
        }
        return [
            ['check'=>'Page title','pass'=>filled($xpath->query('//title')->item(0)?->textContent),'detail'=>'A title element should contain the current page title.'],
            ['check'=>'Indexing directives','pass'=>!$noindex,'detail'=>$noindex?'The HTML includes a noindex directive.':'No noindex directive found in the pasted HTML.'],
            ['check'=>'Canonical URL','pass'=>count($canonical)===1 && $canonical[0]!=='' && (!$expected || $expected===$canonical[0]),
                'detail'=>implode(', ',$canonical) ?: 'No canonical link found.'],
            ['check'=>'JSON-LD syntax','pass'=>$hasJson && !$badJson,'detail'=>!$hasJson?'No JSON-LD blocks found.':($badJson?'At least one JSON-LD block could not be decoded.':'JSON-LD blocks decoded successfully.')],
            ['check'=>'Product offer fields','pass'=>$product,'detail'=>'Checks for a Product name, image, price and currency. Use only as a product-page diagnostic.'],
        ];
    }

    public function duplicateTitles()
    {
        return DB::table('su_seo_entries')->selectRaw('LOWER(TRIM(meta_title)) as title, COUNT(*) as entries')
            ->whereNotNull('published_at')->whereNotNull('meta_title')->where('meta_title','<>','')
            ->groupByRaw('LOWER(TRIM(meta_title))')->havingRaw('COUNT(*) > 1')->orderByDesc('entries')->limit(30)->get();
    }
}
