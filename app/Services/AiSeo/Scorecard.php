<?php

namespace App\Services\AiSeo;

final class Scorecard
{
    public const LABELS = [
        'present' => 'Field has content', 'character_range' => 'Length is within the character target',
        'word_range' => 'Length is within the word target', 'unique_live_title' => 'Title is unique in the store',
        'subject_present' => 'Product model or page subject is present', 'specific_to_subject' => 'Copy is specific to this item',
        'no_repeated_keyword_phrase' => 'Focus phrase is used naturally', 'covers_primary_benefits_or_topic' => 'Explains the main benefits or topic',
        'required_sections' => 'Required sections are covered', 'headings_when_long' => 'Long copy uses headings',
        'minimum_internal_links' => 'Enough internal links', 'internal_links_resolve' => 'Internal links reach published pages',
        'minimum_inline_images' => 'Enough images in the content', 'minimum_verified_specs' => 'Saved specification rows meet the minimum',
        'category_required_specs_verified' => 'Required category specifications are present',
        'renders_existing_spec_table' => 'Existing specification table can render', 'required_primary_image' => 'Product image is present',
        'meaningful_images_have_alt' => 'Meaningful images have alt text', 'alt_text_length' => 'Alt text fits the length target',
    ];

    public const MANUAL = [
        'specific_to_subject', 'covers_primary_benefits_or_topic', 'required_sections',
        'minimum_verified_specs', 'category_required_specs_verified',
    ];

    public function evaluate(array $criteria, array $values, array $signals, array $reviews = []): array
    {
        $earned = $possible = 0;
        $groups = [];
        foreach ($criteria['groups'] as $group) {
            $field = $group['field'];
            $text = $this->plain($values[$field] ?? '');
            $parameters = $criteria['parameters'][$field] ?? [];
            $rows = [];
            $earnedInField = $possibleInField = 0;
            foreach ($group['checks'] as $check) {
                $key = $check['key'];
                $state = $group['applies_when'] === 'has_content_images' && ($signals['images'] ?? 0) === 0
                    ? 'not_applicable'
                    : $this->verdict($key, $field, $text, $parameters, $signals, $reviews);
                if ($state !== 'not_applicable') {
                    $possibleInField += $check['points'];
                }
                if ($state === 'passed') {
                    $earnedInField += $check['points'];
                }
                $row = ['key' => $key, 'label' => self::LABELS[$key] ?? $key,
                    'state' => $state, 'points' => $check['points']];
                if ((!empty($signals['blog_topic']) || !empty($signals['product_topic'])) && in_array($key, ['word_range', 'character_range'], true)) {
                    $unit = $key === 'word_range' ? 'words' : 'characters';
                    $current = $key === 'word_range' ? $this->words($text) : mb_strlen($text);
                    $minimum = $parameters['min_'.$unit] ?? null;
                    $maximum = $parameters['max_'.$unit] ?? null;
                    if ($minimum !== null && $maximum !== null) {
                        $row['measurement'] = "$current $unit, target {$minimum}–{$maximum}";
                    }
                }
                if ($key === 'category_required_specs_verified' && !empty($signals['missing_specs'])) {
                    $row['measurement'] = 'Missing: '.implode(', ', array_map(fn ($name) => str_replace('_', ' ', $name), $signals['missing_specs']));
                }
                if ($state !== 'passed' && $field === 'short_description' && !empty($signals['subject'])) {
                    if ($key === 'subject_present') {
                        $row['measurement'] = 'Use the exact model name: '.$signals['subject'];
                    } elseif ($key === 'covers_primary_benefits_or_topic') {
                        $row['measurement'] = 'Connect a confirmed feature to a practical benefit';
                    }
                }
                $rows[] = $row;
            }
            $earned += $earnedInField;
            $possible += $possibleInField;
            $groups[$field] = ['earned' => $earnedInField, 'possible' => $possibleInField, 'checks' => $rows];
        }

        $score = $possible ? intdiv($earned * 100, $possible) : null;
        $band = collect($criteria['bands'])->first(fn ($row) => $score !== null && $score >= $row['min'] && $score <= $row['max']);

        return ['score' => $score, 'band' => $band['label'] ?? 'Unscored', 'groups' => $groups];
    }

    private function verdict(string $key, string $field, string $text, array $params, array $s, array $reviews): string
    {
        $words = $this->words($text);
        $phrase = trim($s['focus_phrase'] ?? '');
        $found = match ($key) {
            'present' => $text !== '',
            'character_range' => $this->between(mb_strlen($text), $params, 'characters'),
            'word_range' => $this->between($words, $params, 'words'),
            'unique_live_title' => $s['unique_title'] ?? null,
            'subject_present' => $this->subjectPresent($text, $s),
            'no_repeated_keyword_phrase' => $phrase === '' ? 'not_applicable' : mb_substr_count(mb_strtolower($text), mb_strtolower($phrase)) <= 2,
            'headings_when_long' => $words < ($params['headings_apply_at_words'] ?? 220)
                ? 'not_applicable' : ($s['field'][$field]['has_headings'] ?? false),
            'minimum_internal_links' => ($s['field'][$field]['valid_links'] ?? 0) >= ($params['min_internal_links'] ?? 0),
            'internal_links_resolve' => ($s['field'][$field]['links'] ?? 0) === 0
                ? 'not_applicable' : ($s['field'][$field]['invalid_links'] ?? 0) === 0,
            'minimum_inline_images' => ($s['field'][$field]['inline_images'] ?? 0) >= ($params['min_inline_images'] ?? 0),
            'minimum_verified_specs' => ($s['spec_count'] ?? 0) < ($params['min_verified_fields'] ?? 0) ? false : ((!empty($s['verified_specs']) || !empty($s['specs_from_product'])) ? true : null),
            'category_required_specs_verified' => empty($params['required_fields']) ? 'not_applicable'
                : (empty($s['missing_specs']) ? ((!empty($s['verified_specs']) || !empty($s['specs_from_product'])) ? true : null) : false),
            'renders_existing_spec_table' => ($s['spec_count'] ?? 0) > 0,
            'required_primary_image' => ($s['images'] ?? 0) >= ($params['min_primary_images'] ?? 1),
            'meaningful_images_have_alt' => ($s['images'] ?? 0) > 0 && ($s['images_with_alt'] ?? 0) >= ($s['images'] ?? 0),
            'alt_text_length' => ($s['images_with_alt'] ?? 0) === 0 ? 'not_applicable'
                : ($s['longest_alt'] ?? 0) <= ($params['max_alt_characters'] ?? 125),
            'required_sections' => $this->requiredSections($text, $params, $s, $reviews[$field.'.required_sections'] ?? null),
            'covers_primary_benefits_or_topic', 'specific_to_subject' => $this->summaryCheck(
                $text, $s, $reviews[$field.'.'.$key] ?? null
            ),
            default => null,
        };

        if ($found === null && in_array($key, self::MANUAL, true)) {
            $decision = $reviews[$field.'.'.$key] ?? null;
            if (in_array($decision, ['passed', 'failed'], true)) {
                return $decision;
            }
        }

        return match ($found) {
            true => 'passed', false => 'failed', 'not_applicable' => 'not_applicable', default => 'needs_review',
        };
    }

    private function words(string $text): int
    {
        return (int) preg_match_all("/[\p{L}\p{N}]+(?:[’'-][\p{L}\p{N}]+)*/u", $text);
    }

    private function summaryCheck(string $text, array $signals, ?string $review): ?bool
    {
        if ($text === '') {
            return false;
        }
        if (in_array($review, ['passed', 'failed'], true)) {
            return $review === 'passed';
        }
        if (!empty($signals['product_topic'])) {
            if (!$this->subjectPresent($text, $signals)) {
                return null;
            }
            $subject = trim($signals['subject']);
            $details = preg_replace('/'.preg_quote($subject, '/').'/iu', ' ', $text) ?? '';
            if ($this->words($details) < 3) {
                return false;
            }
            foreach ($signals['product_fact_values'] ?? [] as $fact) {
                if (mb_strlen($fact) >= 3 && mb_stripos($details, $fact) !== false) {
                    return true;
                }
            }

            return $this->words($details) >= 6 ? true : null;
        }
        if (empty($signals['blog_topic'])) {
            return null;
        }

        return $this->subjectPresent($text, $signals);
    }

    private function requiredSections(string $text, array $parameters, array $signals, ?string $review): bool|string|null
    {
        $sections = $parameters['required_sections'] ?? [];
        if ($sections === []) {
            return 'not_applicable';
        }
        if ($text === '' || $review === 'failed') {
            return false;
        }
        $verifiedSections = $signals['verified_blog_sections'] ?? $signals['verified_product_sections'] ?? [];
        if (!array_diff($sections, $verifiedSections)) {
            return true;
        }

        return null;
    }

    private function subjectPresent(string $text, array $signals): bool
    {
        $subject = trim($signals['subject'] ?? '');
        if ($text === '' || $subject === '') {
            return false;
        }
        if (mb_stripos($text, $subject) !== false) {
            return true;
        }
        if (empty($signals['blog_topic'])) {
            return false;
        }

        $words = function (string $value): array {
            preg_match_all('/[\p{L}\p{N}]{3,}/u', mb_strtolower($value), $parts);

            return array_unique(array_map(function ($word) {
                $word = strlen($word) > 4 ? rtrim($word, 's') : $word;

                return match ($word) {
                    'authentic', 'genuine' => 'genuine',
                    'smartphone', 'handset', 'phone' => 'phone',
                    default => $word,
                };
            }, $parts[0]));
        };
        $topic = array_diff($words($subject), ['how', 'the', 'for', 'buy', 'and', 'with', 'latest', 'best', 'guide']);
        $shared = count(array_intersect($topic, $words($text)));

        return count($topic) >= 2 && $shared >= max(2, (int) ceil(count($topic) * 0.66));
    }

    private function between(int $length, array $parameters, string $unit): bool
    {
        return $length >= ($parameters['min_'.$unit] ?? 0) && $length <= ($parameters['max_'.$unit] ?? PHP_INT_MAX);
    }

    public function plain(string $value): string
    {
        $value = preg_replace('/<[^>]*>/u', ' ', $value) ?? $value;
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }
}
