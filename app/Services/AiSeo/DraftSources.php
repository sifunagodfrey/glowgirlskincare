<?php

namespace App\Services\AiSeo;

use RuntimeException;

final class DraftSources
{
    public function __construct(private SourcePage $pages) {}

    public function read(array $sources): array
    {
        $usable = $warnings = [];
        foreach ($sources as $index => $source) {
            $value = trim((string) $source);
            if ($value === '') {
                continue;
            }
            $number = $index + 1;
            try {
                if (preg_match('~^(?:[a-z0-9-]+\.)+[a-z]{2,}(?:[/#?]\S*)?$~iD', $value)) {
                    $value = 'https://'.$value;
                }
                if (preg_match('~^https?://[^\r\n]+$~iuD', $value) || filter_var($value, FILTER_VALIDATE_URL)) {
                    $html = $this->pages->fetch($value, 5);
                    $text = $this->pages->articleText($html);
                    $facts = $this->pages->extract($html);
                    $variants = $this->pages->listedVariants($html);
                    if ($variants) {
                        $text = mb_substr(implode("\n", $variants), 0, 2800)."\n".$text;
                    }
                    if ($text === '' && $facts['name'] === '' && $facts['description'] === '' && !$facts['specs']) {
                        throw new RuntimeException('This page had no readable content. Paste its text instead.');
                    }
                } else {
                    $text = trim(strip_tags($value));
                    $facts = $this->pages->paste($text);
                    if ($text === '') {
                        throw new RuntimeException('This source did not contain readable text.');
                    }
                }
                $usable[$number] = ['number' => $number, 'text' => mb_substr($text, 0, 6500)] + $facts;
            } catch (RuntimeException $error) {
                $warnings[] = 'Source '.$number.' — '.$error->getMessage();
            }
        }

        return ['sources' => $usable, 'warnings' => $warnings];
    }
}
