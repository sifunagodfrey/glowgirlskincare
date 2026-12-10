<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

final class ProductSummary
{
    private const FORMATTING = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'del',
        'h2', 'h3', 'ul', 'ol', 'li', 'blockquote', 'a',
    ];

    private const OMIT = ['script', 'style', 'iframe', 'object', 'svg', 'math', 'template'];

    public static function html(?string $summary): string
    {
        $summary = trim($summary ?? '');
        if (! preg_match('/<[a-z][^>]*>/i', $summary)) {
            return nl2br(e($summary), false);
        }

        if (! class_exists(DOMDocument::class)) {
            return e(self::text($summary));
        }

        $document = new DOMDocument();
        $document->loadHTML(
            '<!doctype html><html><head><meta charset="UTF-8"></head><body>' . $summary . '</body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING,
        );

        $body = $document->getElementsByTagName('body')->item(0);

        return $body ? self::children($body) : '';
    }

    public static function text(string $html): string
    {
        $withSpaces = preg_replace('/<br\\s*\\/?\s*>|<\\/(?:p|h2|h3|li|blockquote)>/i', ' ', $html);
        $decoded = html_entity_decode(strip_tags($withSpaces), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\\s+/u', ' ', $decoded) ?? $decoded);
    }

    private static function children(DOMNode $node): string
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $html .= e($child->nodeValue);
                continue;
            }
            if (! $child instanceof DOMElement || in_array($child->tagName, self::OMIT, true)) {
                continue;
            }

            $tag = $child->tagName;
            $content = self::children($child);
            if (! in_array($tag, self::FORMATTING, true)) {
                $html .= $content;
            } elseif ($tag === 'br') {
                $html .= '<br>';
            } elseif ($tag === 'a') {
                $href = trim($child->getAttribute('href'));
                $html .= self::safeLink($href) ? '<a href="' . e($href) . '">' . $content . '</a>' : $content;
            } else {
                $html .= "<$tag>$content</$tag>";
            }
        }

        return $html;
    }

    private static function safeLink(string $url): bool
    {
        return ! str_contains($url, '\\')
            && ! preg_match('/[\x00-\x20\x7f]/', $url)
            && (preg_match('#^(?:https?://|mailto:|tel:)#i', $url)
                || (str_starts_with($url, '/') && ! str_starts_with($url, '//')));
    }
}
