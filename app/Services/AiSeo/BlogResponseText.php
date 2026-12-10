<?php

namespace App\Services\AiSeo;

use DOMDocument;

final class BlogResponseText
{
    public static function unwrap(string $text): ?string
    {
        $text = trim($text);
        $text = preg_replace('/^\x60{3}(?:json)?\s*(.*?)\s*\x60{3}$/is', '$1', $text) ?? $text;
        $decoded = json_decode($text, true);
        if (!is_array($decoded)) {
            return null;
        }

        $value = $decoded['text'] ?? $decoded['properties']['text'] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    public static function hasEnvelope(string $text): bool
    {
        return (bool) preg_match(
            '/^\s*(?:\x60{3}(?:json)?\s*)?\{\s*(?:"text"\s*:|"type"\s*:\s*"object"\s*,\s*"properties"\s*:\s*\{\s*"text"\s*:)/i',
            $text
        );
    }

    public static function legacyArticle(string $html, string $title = ''): string
    {
        if (!str_contains(substr($html, 0, 512), '{')) {
            return $html;
        }

        // Laravel already stores ordinary posts as rich HTML. Only repair an identifiable AI envelope.
        $plain = html_entity_decode(strip_tags(preg_replace(
            '/<\/(?:p|h[1-6]|div)\s*>|<br\b[^>]*>/i', "\n", $html
        ) ?? $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = ltrim($plain);
        if (!self::hasEnvelope($plain)) {
            return $html;
        }

        $body = self::unwrap($plain);
        if ($body === null && preg_match('/^\s*\{(?:\s*"type"\s*:\s*"object"\s*,\s*"properties"\s*:\s*\{)?\s*"text"\s*:\s*"/i', $plain, $prefix)) {
            $body = substr($plain, strlen($prefix[0]));
            $body = preg_replace('/"\s*\}\s*\}?\s*$/s', '', $body) ?? $body;
            $body = strtr($body, ['\r\n' => "\n", '\n' => "\n", '\r' => "\n", '\t' => ' ', '\"' => '"']);
        }
        if ($body === null || trim($body) === '') {
            return '';
        }

        $sanitizer = new ContentHtml;
        $safeHtml = $sanitizer->clean($html);
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8"><div>'.$safeHtml.'</div>', LIBXML_NONET);
        $links = [];
        foreach ($document->getElementsByTagName('a') as $anchor) {
            $href = $anchor->getAttribute('href');
            if ($href !== '' && trim($anchor->textContent) !== '') {
                $links[$href] = ['href' => $href, 'title' => trim($anchor->textContent)];
            }
        }
        $article = (new BlogArticleFormatter($sanitizer))->article($body, array_values($links), min(6, count($links)), $title);
        foreach ($document->getElementsByTagName('img') as $image) {
            $article .= '<p>'.$document->saveHTML($image).'</p>';
        }

        return $article;
    }
}
