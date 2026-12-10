<?php

namespace App\Services\AiSeo;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Validation\ValidationException;

final class BlogArticleFormatter
{
    public function __construct(private ContentHtml $html) {}

    public function article(string $text, array $links, int $linkTarget, string $title = '', array $phones = []): string
    {
        $blocks = [];
        $paragraph = [];
        $list = [];
        $listType = null;
        $hasSection = false;
        $flush = function () use (&$paragraph, &$list, &$listType, &$blocks): void {
            if ($paragraph) {
                $blocks[] = '<p>'.$this->inline(implode(' ', $paragraph)).'</p>';
                $paragraph = [];
            }
            if ($list) {
                $blocks[] = '<'.$listType.'>'.implode('', $list).'</'.$listType.'>';
                $list = [];
                $listType = null;
            }
        };
        foreach (preg_split('/\R/u', trim($text)) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                $flush();
                continue;
            }
            if (preg_match('/^(#{1,6})\s+(.+)$/u', $line, $heading)) {
                $flush();
                if (!$blocks && $title !== '' && mb_strtolower(trim($heading[2])) === mb_strtolower(trim($title))) {
                    continue;
                }
                $level = min(4, max(2, strlen($heading[1])));
                $hasSection = $hasSection || $level === 2;
                $blocks[] = '<h'.$level.'>'.$this->inline($heading[2]).'</h'.$level.'>';
                continue;
            }
            if (preg_match('/^\*\*([^*]{3,100})\*\*$/u', $line, $heading) && !preg_match('/[.!?]$/u', $heading[1])) {
                $flush();
                $level = $hasSection ? 3 : 2;
                $hasSection = true;
                $blocks[] = '<h'.$level.'>'.$this->inline($heading[1]).'</h'.$level.'>';
                continue;
            }
            if (preg_match('/^([-*+]|[0-9]{1,3}\.)\s+(.+)$/u', $line, $bullet)) {
                $type = ctype_digit($bullet[1][0]) ? 'ol' : 'ul';
                if ($paragraph || ($listType !== null && $listType !== $type)) {
                    $flush();
                }
                $listType = $type;
                $list[] = '<li>'.$this->inline($bullet[2]).'</li>';
                continue;
            }
            if ($list) {
                $flush();
            }
            $paragraph[] = $line;
        }
        $flush();
        if (!$hasSection && $blocks) {
            array_splice($blocks, count($blocks) > 1 && str_starts_with($blocks[0], '<p>') ? 1 : 0, 0, ['<h2>What to know</h2>']);
        }

        $article = $this->linkParagraphs(implode("\n", $blocks), $links, $linkTarget);
        if ($phones) {
            $article .= count($phones) === 1 ? '<h2>A phone from the store catalogue</h2>' : '<h2>Phones to explore at Glowgirl Skincare Kenya</h2>';
            foreach ($phones as $phone) {
                $name = e($phone['title']);
                $article .= '<h3>'.$name.'</h3><p><img src="'.e($phone['image']).'" alt="'.$name.'"></p>'
                    .'<p>See <a href="'.e($phone['href']).'">'.$name.'</a> in the Glowgirl Skincare Kenya catalogue.</p>';
            }
        }

        return $this->html->clean($article);
    }

    public function previousDraft(string $html, array $links, int $linkTarget): string
    {
        if (trim(strip_tags($html)) === '') {
            throw ValidationException::withMessages(['content' => 'Add an article before formatting it.']);
        }
        // Keep this repair for plain-text drafts. Rebuilding rich posts could drop editor-only markup.
        if (preg_match('/<(?!\/?(?:p|br|div|span)\b)[a-z\/]/i', $html)) {
            throw ValidationException::withMessages(['content' => 'This article already contains formatted elements. Keep it in the editor or generate a separate replacement draft to review.']);
        }
        $text = preg_replace('/<br\b[^>]*>/i', "\n", $html) ?? $html;
        $text = preg_replace('/<\/(?:p|div)\s*>/i', "\n\n", $text) ?? $text;

        return $this->article(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $links, $linkTarget);
    }

    private function inline(string $line): string
    {
        $line = preg_replace('/!?\[([^\]\r\n]+)\]\([^\)\r\n]*\)/u', '$1', $line) ?? $line;
        $line = preg_replace('~https?://[^\s<>]+~iu', '', $line) ?? $line;
        $line = preg_replace('/(?<![a-z0-9.])(?:www\.)?glowgirl\.com\b/iu', 'Glowgirl Skincare Kenya', $line) ?? $line;
        $escaped = e(trim($line));
        $escaped = preg_replace('/\*\*([^*]+)\*\*/u', '<strong>$1</strong>', $escaped) ?? $escaped;

        return preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/u', '<em>$1</em>', $escaped) ?? $escaped;
    }

    private function linkParagraphs(string $html, array $links, int $limit): string
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8"><div id="article">'.$html.'</div>', LIBXML_NONET);
        $root = $dom->getElementById('article');
        $xpath = new DOMXPath($dom);
        $paragraphs = iterator_to_array($xpath->query('.//p', $root));
        if (!$paragraphs) {
            $paragraphs[] = $root->appendChild($dom->createElement('p'));
        }
        $used = [];
        $candidates = [];
        foreach ($links as $link) {
            if (isset($link['href'], $link['title']) && str_starts_with($link['href'], '/')
                && !str_starts_with($link['href'], '//') && !isset($candidates[$link['href']])) {
                $candidates[$link['href']] = $link;
            }
        }
        foreach ($paragraphs as $paragraph) {
            foreach ($candidates as $href => $link) {
                if (count($used) >= $limit) break 2;
                if (!isset($used[$href]) && $this->linkMention($dom, $xpath, $paragraph, $link)) {
                    $used[$href] = true;
                    break;
                }
            }
        }
        foreach ($candidates as $href => $link) {
            if (count($used) >= $limit) break;
            if (isset($used[$href])) continue;
            $index = count($paragraphs) > 1
                ? min(count($paragraphs) - 1, max(1, intdiv(count($paragraphs) * (count($used) + 1), $limit + 1)))
                : 0;
            $paragraph = $paragraphs[$index];
            $paragraph->appendChild($dom->createTextNode(' See '));
            $paragraph->appendChild($this->anchor($dom, $href, $link['title']));
            $paragraph->appendChild($dom->createTextNode(' for more details.'));
            $used[$href] = true;
        }

        foreach ($candidates as $href => $link) {
            if ($link['title'] === 'Glowgirl Skincare Kenya' && !isset($used[$href])) {
                $paragraph = $paragraphs[count($paragraphs) - 1];
                $paragraph->appendChild($dom->createTextNode(' Explore the current range at '));
                $paragraph->appendChild($this->anchor($dom, $href, $link['title']));
                $paragraph->appendChild($dom->createTextNode('.'));
                break;
            }
        }

        return $this->html->clean(implode("\n", array_map(fn ($node) => $dom->saveHTML($node), iterator_to_array($root->childNodes))));
    }

    private function linkMention(DOMDocument $dom, DOMXPath $xpath, DOMElement $paragraph, array $link): bool
    {
        foreach ($xpath->query('.//text()[not(ancestor::a)]', $paragraph) as $node) {
            foreach ([$link['title'], ...($link['aliases'] ?? [])] as $label) {
                if ($label === '' || !preg_match('~(?<![\p{L}\p{N}])'.preg_quote($label, '~').'(?![\p{L}\p{N}])~iu',
                    $node->textContent, $match, PREG_OFFSET_CAPTURE)) {
                    continue;
                }
                [$text, $offset] = $match[0];
                $parent = $node->parentNode;
                $parent->insertBefore($dom->createTextNode(substr($node->textContent, 0, $offset)), $node);
                $parent->insertBefore($this->anchor($dom, $link['href'], $text), $node);
                $parent->insertBefore($dom->createTextNode(substr($node->textContent, $offset + strlen($text))), $node);
                $parent->removeChild($node);

                return true;
            }
        }

        return false;
    }

    private function anchor(DOMDocument $dom, string $href, string $text): DOMElement
    {
        $anchor = $dom->createElement('a');
        $anchor->setAttribute('href', $href);
        $anchor->appendChild($dom->createTextNode($text));

        return $anchor;
    }
}
