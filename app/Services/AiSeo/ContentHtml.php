<?php

namespace App\Services\AiSeo;

use DOMDocument;
use DOMElement;
use DOMXPath;

final class ContentHtml
{
    public function paragraphs(string $plain): string
    {
        return implode("\n", array_map(fn ($text) => '<p>'.nl2br(e(trim($text)), false).'</p>', preg_split('/\R{2,}/u', $plain) ?: []));
    }

    public function linkSection(array $links): string
    {
        if (!$links) {
            return '';
        }
        $items = '';
        foreach ($links as $link) {
            if ($this->localPath($link['href'] ?? '')) {
                $items .= '<li><a href="'.e($link['href']).'">'.e($link['title']).'</a></li>';
            }
        }

        return $items === '' ? '' : '<h2>Related pages</h2><ul>'.$items.'</ul>';
    }

    public function clean(string $html, bool $absoluteLinks = false): string
    {
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8"><div id="seo-root">'.$html.'</div>', LIBXML_NONET);
        $root = $dom->getElementById('seo-root');
        if (!$root) {
            return '';
        }

        $xpath = new DOMXPath($dom);
        $blocked = $xpath->query('.//script|.//style|.//object|.//svg|.//math|.//form|.//template|.//iframe|.//video|.//audio', $root);
        foreach (iterator_to_array($blocked) as $node) {
            $node->parentNode?->removeChild($node);
        }
        $allowed = ['p', 'div', 'span', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'strong', 'b',
            'em', 'i', 'u', 's', 'a', 'img', 'figure', 'figcaption', 'table', 'caption', 'thead', 'tbody',
            'tfoot', 'tr', 'th', 'td', 'br', 'hr'];
        foreach (iterator_to_array($xpath->query('.//*', $root)) as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            if (!in_array($node->tagName, $allowed, true)) {
                while ($node->firstChild) {
                    $node->parentNode->insertBefore($node->firstChild, $node);
                }
                $node->parentNode->removeChild($node);
                continue;
            }
            $attrs = match ($node->tagName) {
                'a' => ['href', 'title'],
                'img' => ['src', 'alt', 'width', 'height'],
                'th', 'td' => ['scope', 'colspan', 'rowspan'],
                default => [],
            };
            foreach (iterator_to_array($node->attributes) as $attr) {
                if (!in_array($attr->name, $attrs, true)
                    || ($attr->name === 'href' && !$this->localPath($attr->value))
                    || ($attr->name === 'src' && (!$this->localPath($attr->value) || !preg_match('~^/(?:[^/]+/)*(uploads|storage)/.+\.(jpg|jpeg|png|gif|webp|avif)$~iD', $attr->value)))
                    || (in_array($attr->name, ['width', 'height', 'colspan', 'rowspan'], true) && !preg_match('/^[1-9][0-9]{0,3}$/D', $attr->value))) {
                    $node->removeAttributeNode($attr);
                } elseif ($absoluteLinks && in_array($attr->name, ['href', 'src'], true)) {
                    $attr->value = StorefrontUrls::absolute($attr->value);
                }
            }
            if ($node->tagName === 'img' && !$node->hasAttribute('src')) {
                $node->parentNode?->removeChild($node);
            }
        }

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }
        return trim($output);
    }

    private function localPath(string $value): bool
    {
        return str_starts_with($value, '/') && !str_starts_with($value, '//')
            && !preg_match('~[\\\\\x00-\x20]|\.\.|%2f|%5c~i', $value);
    }
}
