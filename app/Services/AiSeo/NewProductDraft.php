<?php

namespace App\Services\AiSeo;

use App\Models\Manage\Products\Product;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class NewProductDraft
{
    public function __construct(private Providers $providers, private ProductCopy $copy, private ProductDrafts $scores) {}

    public function generate(array $sources, string $brief, ?int $categoryId = null): array
    {
        $categories = DB::table('su_product_categories')->orderBy('name')->get(['id', 'name', 'slug']);
        $brands = DB::table('su_brands')->orderBy('name')->get(['id', 'name']);
        $filters = DB::table('su_filter_groups as g')->join('su_filter_options as o', 'o.filter_group_id', '=', 'g.id')
            ->where('g.name', '<>', 'Price')->get(['g.name', 'o.value'])->groupBy('name');
        $category = $categories->firstWhere('id', $categoryId);
        $criteria = $this->copy->criteria($category?->id);
        $fields = ['short_description', 'detailed_description'];
        $writing = [...$fields, 'meta_title', 'meta_description'];
        $categoryTargets = [];
        foreach ($category ? [] : $this->copy->categoryProfiles() as $id => $profile) {
            foreach ($fields as $field) {
                $categoryTargets[$id][$field] = $this->copy->targets($profile, $field);
            }
        }
        $result = $this->providers->generate('detailed_description', [
            'product_form' => true, 'brief' => $brief, 'sources' => array_values($sources),
            'categories' => $categories->map(fn ($category) => ['id' => $category->id, 'name' => $category->name])->all(), 'brands' => $brands->all(),
            'variant_filters' => $filters->map(fn ($rows) => $rows->pluck('value')->all())->all(),
            'selected_category_id' => $category?->id, 'category_description_targets' => $categoryTargets,
            'editorial' => $criteria['editorial_guidance'] ?? [],
            'targets' => array_combine($writing, array_map(fn ($field) => $this->copy->targets($criteria, $field), $writing)),
            'style_examples' => $this->writingExamples($category?->id, $fields),
        ], null, function ($text) use ($category, $categories, $criteria, $categoryTargets, $fields, $writing, $sources, $brief) {
            $data = $this->validateOutput($text);
            $category = $category ?? $categories->firstWhere('id', $data['category_id']);
            $data['category_id'] = $category?->id;
            $issues = StoreWriting::issues(implode("\n", array_intersect_key($data, array_flip(['name', ...$writing]))));
            $product = new Product;
            $product->id = 0;
            $data['meta_title'] = ProductMetaTitle::forProduct($data['meta_title'], $data['name']);
            [$specs] = $this->sourceSpecifications($data['specifications'], $sources, $brief);
            $data['meta_description'] = $this->copy->generationText($data['meta_description'], 'meta_description', $data['name'],
                $this->copy->targets($this->copy->criteria($category?->id), 'meta_description'));
            foreach ($fields as $field) {
                $targets = $categoryTargets[$category?->id][$field] ?? $this->copy->targets($criteria, $field);
                $data[$field] = $this->copy->generationText($data[$field], $field, $data['name'], $targets);
                $data[$field] = $this->copy->formatted($data[$field], $field, $data['name'],
                    $field === 'detailed_description' ? $this->links($category) : []);
                $issues = [...$issues, ...$this->copy->checks($data[$field], $field, $targets)];
            }
            $data['report'] = $this->scores->candidateReport($product, ['specifications' => $specs] + $data, (bool) $specs);
            $issues = array_unique([...$issues, ...StoreWriting::scoreIssues($data['report'], $writing, ['minimum_inline_images'])]);
            if ($issues) {
                throw new ProductCopyMismatch($issues);
            }

            return $data;
        });
        $data = $result['validated'];
        [$specifications, $warnings, $variantEvidence] = $this->sourceSpecifications($data['specifications'], $sources, $brief);
        if (!$specifications) {
            $warnings[] = 'No specification could be verified. Add a supported specification before saving.';
        }
        [$variants, $axes, $variantWarnings] = $this->variants($data['variants'], $filters->all(), $variantEvidence);
        $category = $categories->firstWhere('id', $data['category_id']);
        $brand = $brands->firstWhere('id', $data['brand_id']);
        if (!$category) {
            $warnings[] = 'Choose a category before saving.';
        }

        return [
            'name' => $data['name'], 'category_id' => $category?->id, 'brand_id' => $brand?->id,
            'meta_title' => ProductMetaTitle::forProduct($data['meta_title'], $data['name']), 'meta_description' => $data['meta_description'],
            'short_description' => $data['short_description'], 'detailed_description' => $data['detailed_description'],
            'report' => $data['report'], 'specification_proof' => $this->scores->specificationProof(0, $data['name'], $specifications),
            'specifications' => $specifications, 'attributes' => $axes, 'variants' => $variants,
            'warnings' => array_values(array_unique([...$warnings, ...$variantWarnings])),
            'provider' => Providers::LABELS[$result['provider']] ?? $result['provider'],
        ];
    }

    public function regenerate(Product $product, string $field, array $sources, string $brief): array
    {
        $category = $product->category;
        $criteria = $this->copy->criteria($product->category_id);
        $targets = $this->copy->targets($criteria, $field);
        $specifications = new ProductSpecifications;
        $savedSpecs = $specifications->rows($product);
        $parsedDescription = (new SourcePage)->paste(preg_replace('/<\/(?:p|li|div|h[2-4])\s*>|<br\s*\/?\s*>/iu', "\n", $product->detailed_description ?? '') ?? '');
        $descriptionSpecs = array_filter($parsedDescription['specs'], fn ($row) => $specifications->isSpecificationLabel($row['name']));
        $availableSpecs = $specifications->merge($savedSpecs, $descriptionSpecs);
        $references = array_filter($sources, fn ($source) => $source['name'] === ''
            || str_contains($this->copy->key($source['name']), $this->copy->key($product->name)));
        $references[5] = [
            'number' => 5, 'name' => $product->name, 'specs' => $availableSpecs, 'text' => '',
            'description' => mb_substr(trim(strip_tags(($product->short_description ?? '')."\n".($product->detailed_description ?? ''))), 0, 6000),
        ];
        $current = $this->scores->currentReport($product);
        try {
            $result = $this->providers->generate($field === 'specifications' ? 'detailed_description' : $field, [
                'product_editor_field' => $field, 'target' => $product->name, 'brief' => $brief,
                'sources' => array_values($references), 'targets' => $targets,
                'editorial' => $criteria['editorial_guidance'] ?? [],
                'style_examples' => $this->writingExamples($product->category_id, [$field]),
            ], null, function ($text) use ($field, $product, $category, $targets, $references, $brief, $availableSpecs, $specifications) {
                if ($field === 'specifications') {
                    $data = json_decode(BlogResponseText::unwrap($text) ?? $text, true, 16);
                    $rows = $data['specifications'] ?? (is_array($data) && array_is_list($data) ? $data : []);
                    [$rows, $warnings] = $this->sourceSpecifications(array_slice((array) $rows, 0, 48), $references, $brief);

                    return $this->specificationDraft($product, $specifications->merge($availableSpecs, $rows), $warnings);
                }
                $copy = $this->copy->generationText($text, $field, $product->name, $targets);
                $html = $this->copy->formatted($copy, $field, $product->name,
                    $field === 'detailed_description' ? $this->links($category) : []);
                $report = $this->scores->candidateReport($product, [$field => $html]);
                $issues = [...StoreWriting::issues($text), ...$this->copy->checks($html, $field, $targets),
                    ...StoreWriting::scoreIssues($report, [$field], ['minimum_inline_images'])];
                if ($issues) {
                    throw new ProductCopyMismatch($issues);
                }

                return $html;
            });
        } catch (RuntimeException $error) {
            if ($field !== 'specifications' || $error instanceof \Illuminate\Database\QueryException) {
                throw $error;
            }
            $suggestions = [];
            foreach ($references as $source) {
                if ($source['number'] !== 5 && ($source['name'] === '' || !str_contains($this->copy->key($source['name']), $this->copy->key($product->name)))) {
                    continue;
                }
                foreach ($source['specs'] as $spec) {
                    $suggestions[] = $spec + ['source' => $source['number']];
                }
            }
            foreach ((new SourcePage)->paste($brief)['specs'] as $spec) {
                $suggestions[] = $spec + ['source' => 0];
            }
            [$rows, $warnings] = $this->sourceSpecifications($suggestions, $references, $brief);
            if (!$rows && !$suggestions) {
                if ($error instanceof ProviderDraftFailed) {
                    throw $error;
                }
                throw new ProductCopyMismatch(['No exact-model specifications could be verified. Paste confirmed details as “Field: value” lines or supply the manufacturer product page.']);
            }
            $result['validated'] = $this->specificationDraft($product, $specifications->merge($availableSpecs, $rows), $warnings);
        }

        if ($field === 'specifications') {
            return $result['validated'] + ['name' => $product->name, 'current_report' => $current];
        }

        return ['name' => $product->name, $field => $result['validated'], 'current_report' => $current,
            'report' => $this->scores->candidateReport($product, [$field => $result['validated']])];
    }

    private function specificationDraft(Product $product, array $rows, array $warnings): array
    {
        $report = $this->scores->candidateReport($product, ['specifications' => $rows], (bool) $rows);
        $issues = StoreWriting::scoreIssues($report, ['specifications']);
        if (!$rows) {
            throw new ProductCopyMismatch(['No specifications could be found in the saved table or description. Paste confirmed details as “Field: value” lines.']);
        }
        if ($issues) {
            $missing = array_values(array_filter(array_map(fn ($check) => $check['measurement'] ?? null,
                $report['groups']['specifications']['checks'] ?? [])));
            $warnings = [...$warnings, ...($missing ?: $issues)];
        }

        return ['specifications' => $rows, 'report' => $report, 'warnings' => $warnings,
            'specification_proof' => $this->scores->specificationProof((int) $product->id, $product->name, $rows)];
    }

    private function writingExamples(?int $category, array $fields): array
    {
        return $this->copy->examples($category, $fields)->map(fn ($row) => [
            'field' => $row->field_key, 'example' => mb_substr($row->example_text, 0, 1600),
        ])->all();
    }

    private function links(?object $category): array
    {
        $links = [['title' => 'skincare catalog', 'href' => StorefrontUrls::path(route('frontend.products', [], false))]];
        if (!$category || !$category->slug) {
            $links[] = ['title' => 'Product categories', 'href' => StorefrontUrls::path(route('frontend.categories', [], false))];
        }
        if ($category && $category->slug) {
            array_unshift($links, [
                'title' => $category->name,
                'href' => StorefrontUrls::path(route('frontend.categories.show', $category->slug, false)),
            ]);
        }

        return $links;
    }

    private function sourceSpecifications(array $suggestions, array $sources, string $brief): array
    {
        $warnings = [];
        $evidence = $variantEvidence = [0 => $brief];
        $reported = [];
        foreach ($sources as $source) {
            $variantEvidence[$source['number']] = $source['text'];
            $points = array_map(fn ($spec) => $spec['name'].': '.$spec['value'], $source['specs']);
            $evidence[$source['number']] = implode("\n", [$source['name'], $source['description'], $source['text'], ...$points]);
            foreach ($source['specs'] as $spec) {
                $reported[$this->key($spec['name'])][$this->key($spec['value'])] = true;
            }
        }
        $specifications = [];
        foreach ($suggestions as $spec) {
            if (!is_array($spec) || !is_string($spec['name'] ?? null) || !is_string($spec['value'] ?? null)) {
                continue;
            }
            $name = trim(strip_tags($spec['name']));
            $value = trim(strip_tags($spec['value']));
            $key = $this->key($name);
            if ($key === '' || mb_strlen($name) > 100 || mb_strlen($value) > 500
                || StoreWriting::issues($name.' '.$value)
                || preg_match('/\b(price|stock|availability|warranty|shipping|delivery|offer|discount)\b/i', $name)) {
                continue;
            }
            if (count($reported[$key] ?? []) > 1) {
                $warnings[] = 'Sources disagree on '.$name.'. Confirm its value in the specification table.';
                continue;
            }
            if ($this->supported($value, $evidence[(int) ($spec['source'] ?? -1)] ?? '')) {
                if (isset($specifications[$key]) && $specifications[$key]['value'] !== $value) {
                    $warnings[] = 'Review the suggested values for '.$name.'.';
                    unset($specifications[$key]);
                    $reported[$key] = ['conflict' => true, 'review' => true];
                    continue;
                }
                $specifications[$key] = ['name' => $name, 'value' => $value];
            }
        }
        return [array_values($specifications), array_values(array_unique($warnings)), $variantEvidence];
    }

    private function validateOutput(string $text): array
    {
        $data = json_decode(BlogResponseText::unwrap($text) ?? $text, true, 16);
        $limits = ['name' => 255, 'meta_title' => 160, 'meta_description' => 255, 'short_description' => Providers::FIELDS['short_description'][1], 'detailed_description' => Providers::FIELDS['detailed_description'][1]];
        $result = [];
        foreach ($limits as $field => $limit) {
            $value = is_string($data[$field] ?? null) ? trim($data[$field]) : '';
            if ($value === '' || mb_strlen($value) > $limit || $value !== strip_tags($value)) {
                throw new RuntimeException('The provider returned an incomplete product draft.');
            }
            $result[$field] = $value;
        }
        foreach (['category_id', 'brand_id'] as $field) {
            $result[$field] = filter_var($data[$field] ?? null, FILTER_VALIDATE_INT) ?: null;
        }
        foreach (['specifications', 'variants'] as $field) {
            $result[$field] = is_array($data[$field] ?? null) ? array_slice($data[$field], 0, 48) : [];
        }

        return $result;
    }

    private function variants(array $rows, array $catalogue, array $evidence): array
    {
        $mapped = $axes = $warnings = [];
        $aliases = ['ram' => 'memory', 'storage' => 'internalstorage', 'rom' => 'internalstorage', 'colour' => 'color'];
        foreach ($rows as $row) {
            $values = is_array($row) && is_array($row['attributes'] ?? null) ? $row['attributes'] : [];
            if (!$values) {
                continue;
            }
            $source = $evidence[(int) ($row['source'] ?? -1)] ?? '';
            $combo = [];
            foreach ($values as $name => $value) {
                if (!is_string($name) || !is_string($value) || !$this->supported($value, $source)) {
                    continue;
                }
                $axis = $aliases[$this->key($name)] ?? $this->key($name);
                foreach ($catalogue as $label => $options) {
                    if ($this->key($label) !== $axis) {
                        continue;
                    }
                    $match = $options->first(fn ($option) => $this->key($option->value) === $this->key($value));
                    if ($match && !preg_match('~[,]|\s/\s~', $match->value)) {
                        $combo[$label] = $match->value;
                    }
                    break;
                }
            }
            $verified = false;
            foreach (preg_split('/\R/u', $source) ?: [] as $line) {
                if ($combo && count(array_filter($combo, fn ($value) => $this->supported($value, $line))) === count($combo)) {
                    $verified = true;
                    break;
                }
            }
            if (count($combo) !== count($values) || !$verified) {
                $description = implode(' / ', array_filter($values, 'is_string'));
                $warnings[] = 'Variant '.$description.' needs manual mapping or stronger source evidence.';
                continue;
            }
            ksort($combo, SORT_NATURAL | SORT_FLAG_CASE);
            if ($axes && array_keys($axes) !== array_keys($combo)) {
                $warnings[] = 'Variant '.implode(' / ', $combo).' uses different attributes. Review it in the variant editor.';
                continue;
            }
            foreach ($combo as $axis => $value) {
                $axes[$axis][$value] = $value;
            }
            $code = implode(' / ', $combo);
            if (mb_strlen($code) <= 150) {
                $mapped[$code] = ['code' => $code, 'attributes' => $combo];
            }
        }

        return [
            array_values($mapped),
            array_map(fn ($axis, $values) => ['name' => $axis, 'values' => array_values($values)], array_keys($axes), $axes),
            $warnings,
        ];
    }

    private function supported(string $value, string $source): bool
    {
        preg_match_all('/\p{L}+|\p{N}+/u', $value, $parts);
        if (!$parts[0]) {
            return false;
        }
        $pattern = implode('[^\p{L}\p{N}]*', array_map(fn ($part) => preg_quote($part, '~'), $parts[0]));

        return (bool) preg_match('~(?<![\p{L}\p{N}])'.$pattern.'(?![\p{L}\p{N}])~iu', $source);
    }

    private function key(string $value): string
    {
        return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower(trim($value))) ?? '';
    }
}
