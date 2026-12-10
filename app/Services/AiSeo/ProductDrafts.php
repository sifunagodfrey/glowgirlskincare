<?php

namespace App\Services\AiSeo;

use App\Models\Manage\Products\Product;
use DOMDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProductDrafts
{
    public function __construct(
        private Rules $rules,
        private Providers $providers,
        private Scorecard $scorecard,
        private Activity $activity,
        private ProductImages $images,
        private ContentHtml $html
    ) {}

    public function generate(Product $product, string $field, int $actor): int
    {
        $rule = $this->rules->current('product', $product->category_id);
        if (!$rule) {
            throw ValidationException::withMessages(['draft' => 'Seed the product scoring rules first.']);
        }

        $criteria = $this->decode($rule->criteria);
        $entry = $this->entry($product->id);
        $version = $entry?->lock_version ?? 0;
        $productVersion = $product->getRawOriginal('updated_at');
        $baseValues = $this->values($product, $entry);
        $examples = DB::table('su_ai_seo_examples')->where('is_active', true)->where('content_type', 'product')
            ->where(fn ($query) => $query->whereNull('category_id')->orWhere('category_id', $product->category_id))
            ->where(fn ($query) => $query->whereNull('field_key')->orWhere('field_key', $field))
            ->orderByRaw('CASE WHEN category_id IS NULL THEN 1 ELSE 0 END')
            ->latest('id')->limit(4)->get();
        $facts = $this->specifications($product);
        $category = $product->category;
        $publishedExcerpts = DB::table('su_blog_posts')->where('is_published', true)
            ->where('published_at', '<=', now())->latest('published_at')->limit(3)
            ->get(['title', 'excerpt'])
            ->map(fn ($post) => [
                'title' => mb_substr($post->title, 0, 140),
                'excerpt' => mb_substr($this->scorecard->plain($post->excerpt ?? ''), 0, 320),
            ])->all();
        $titleDraft = $field === 'meta_title';
        $styleExamples = $examples->map(function ($row) use ($titleDraft) {
            $text = mb_substr($row->example_text, 0, 1600);

            return $titleDraft ? ProductMetaTitle::clean($text) : $text;
        })->filter()->values()->all();
        $copy = new ProductCopy($this->rules, $this->html, $this->scorecard);
        $isDescription = in_array($field, ['short_description', 'detailed_description'], true);
        $targets = $copy->targets($criteria, $field);
        $links = $field === 'detailed_description' ? $this->productLinks($product) : [];
        if ($field === 'detailed_description' && count($links) < 2) {
            $links[] = ['title' => 'skincare catalog', 'href' => StorefrontUrls::path(route('frontend.products', [], false))];
            if (count($links) < 2) {
                $links[] = ['title' => 'Product categories', 'href' => StorefrontUrls::path(route('frontend.categories', [], false))];
            }
        }
        $checked = $isDescription || in_array($field, ['meta_title', 'meta_description'], true);
        $imagePath = $field === 'image_alt' ? $this->images->path($product->thumbnail) : null;
        $generated = $this->providers->generate($field, [
            'content_type' => 'product', 'target' => $product->name, 'category' => $category?->name,
            'category_context' => mb_substr($this->scorecard->plain($category?->description ?? ''), 0, 500),
            'published_blog_style' => $field === 'detailed_description' ? $publishedExcerpts : [],
            'field' => $field, 'editorial' => $criteria['editorial_guidance'] ?? [],
            'targets' => $targets,
            'saved_product_description' => mb_substr($this->scorecard->plain($baseValues['detailed_description']), 0, 3500),
            'existing_text' => mb_substr($this->scorecard->plain($baseValues[$field]), 0, 2400),
            'catalog_specifications' => $facts,
            'style_examples' => $styleExamples,
        ] + ($checked ? ['product_score_validation' => true] : []) + ($isDescription ? ['product_editor_field' => $field] : []), $this->images->data($imagePath),
            $checked ? function ($text) use ($copy, $field, $product, $links, $targets, $isDescription) {
                $original = $text;
                $text = $copy->generationText($text, $field, $product->name, $targets);
                $formatted = $isDescription ? $copy->formatted($text, $field, $product->name, $links) : $text;
                $report = $this->candidateReport($product, [$field => $formatted]);
                $checks = [...StoreWriting::issues($original), ...StoreWriting::scoreIssues($report, [$field], ['minimum_inline_images'])];
                if ($isDescription) {
                    $checks = array_unique([...$checks, ...$copy->checks($formatted, $field, $targets)]);
                }
                if ($checks) {
                    throw new ProductCopyMismatch($checks);
                }

                return ['text' => $text, 'formatted' => $formatted];
            } : null);

        return DB::transaction(function () use ($product, $field, $actor, $rule, $criteria, $generated, $examples, $version, $productVersion, $baseValues, $imagePath, $links) {
            $entry = $this->ensureEntry($product->id);
            $currentProduct = Product::query()->findOrFail($product->id);
            if ((int) $entry->lock_version !== (int) $version
                || $currentProduct->getRawOriginal('updated_at') !== $productVersion
                || $this->values($currentProduct, $entry) !== $baseValues) {
                throw ValidationException::withMessages(['draft' => 'The product changed during generation. Generate a fresh draft.']);
            }

            $payload = $this->draftPayload($currentProduct, $entry, $field, $generated['validated']['text'] ?? $generated['text'], $imagePath, (int) $rule->id);
            if (isset($generated['validated']) && in_array($field, ['short_description', 'detailed_description'], true)) {
                $payload['formatted_html'] = $generated['validated']['formatted'];
                $payload['internal_links'] = $links;
                $payload['review_basis'] = $this->reviewBasis($currentProduct, $entry, $field, $payload['formatted_html']);
            }
            $report = $this->score($currentProduct, $entry, $field, $payload, $criteria);
            $id = DB::table('su_seo_revisions')->insertGetId([
                'entry_id' => $entry->id, 'rule_id' => $rule->id, 'field_key' => $field,
                'provider' => $generated['provider'], 'model' => $generated['model'], 'prompt_version' => $field === 'meta_title' ? ProductMetaTitle::PROMPT_VERSION : Providers::PROMPT_VERSION,
                'payload' => $this->encode($payload), 'previous_values' => $this->encode([$field => $baseValues[$field]]),
                'source_evidence' => $this->encode(['product_id' => $product->id, 'example_ids' => $examples->pluck('id')->all()]),
                'findings' => $this->encode($report), 'score' => $report['score'],
                'base_lock_version' => $version, 'created_by' => $actor, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->activity->add($actor, 'draft.generated', [
                'draft_id' => $id, 'product_id' => $product->id, 'provider' => $generated['provider'], 'field' => $field,
                'fallback_attempts' => $generated['failed_attempts'], 'score' => $report['score'],
            ]);
            return $id;
        }, 3);
    }

    public function review(int $id, array $decisions, int $actor, ?string $text = null, ?int $productId = null): void
    {
        DB::transaction(function () use ($id, $decisions, $actor, $text, $productId) {
            $draft = $this->find($id, true);
            abort_unless($productId === null || (int) $draft->content_id === $productId, 404);
            $product = Product::query()->findOrFail($draft->content_id);
            $entry = $this->entry($product->id, true);
            $rule = DB::table('su_ai_seo_rules')->find($draft->rule_id);
            if (!$rule) {
                throw ValidationException::withMessages(['draft' => 'The scoring profile is unavailable. Generate another draft.']);
            }

            $payload = $this->decode($draft->payload);
            if ($text !== null) {
                $payload['text'] = $this->draftText($draft->field_key, $text);
            }
            if (isset($payload['formatted_html'])) {
                $copy = new ProductCopy($this->rules, $this->html, $this->scorecard);
                $payload['formatted_html'] = $copy->formatted($payload['text'], $draft->field_key, $product->name, $payload['internal_links'] ?? []);
            }
            $report = $this->decode($draft->findings);
            $reviews = [];
            foreach ($report['groups'] as $group => $section) {
                foreach ($section['checks'] as $check) {
                    if (in_array($check['key'], Scorecard::MANUAL, true)) {
                        $decision = $decisions[$group][$check['key']] ?? null;
                        if (in_array($decision, ['passed', 'failed'], true)) {
                            $reviews[$group.'.'.$check['key']] = $decision;
                        }
                    }
                }
            }
            $payload['reviews'] = $reviews;
            $payload['review_basis'] = $this->reviewBasis(
                $product, $entry, $draft->field_key, $payload['formatted_html'] ?? ($payload['text'].$this->html->linkSection($payload['internal_links'] ?? []))
            );
            $report = $this->score($product, $entry, $draft->field_key, $payload, $this->decode($rule->criteria));
            DB::table('su_seo_revisions')->where('id', $id)->update([
                'payload' => $this->encode($payload), 'findings' => $this->encode($report),
                'score' => $report['score'], 'updated_at' => now(),
            ]);
            $this->activity->add($actor, 'draft.reviewed', ['draft_id' => $id, 'product_id' => $product->id, 'score' => $report['score']]);
        }, 3);
    }

    public function draftText(string $field, string $text): string
    {
        $text = trim($text);
        $plain = $text === strip_tags($text);
        if ($field === 'meta_title') {
            $text = ProductMetaTitle::clean($text);
        }
        $limit = Providers::FIELDS[$field][1] ?? 0;
        if ($text === '' || mb_strlen($text) > $limit || !$plain) {
            throw ValidationException::withMessages(['draft' => 'Enter plain text within the field limit of '.$limit.' characters.']);
        }

        return $text;
    }

    public function manual(Product $product, string $field, string $text, int $actor): int
    {
        return DB::transaction(function () use ($product, $field, $text, $actor) {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $entry = $this->ensureEntry($product->id);
            $rule = $this->rules->current('product', $product->category_id);
            if (!$rule) {
                throw ValidationException::withMessages(['draft' => 'Seed the product scoring rules first.']);
            }
            $path = $field === 'image_alt' ? $this->images->path($product->thumbnail) : null;
            if ($field === 'image_alt' && !$path) {
                throw ValidationException::withMessages(['draft' => 'Save a product thumbnail first.']);
            }

            $payload = $this->draftPayload($product, $entry, $field, $this->draftText($field, $text), $path, (int) $rule->id);
            $report = $this->score($product, $entry, $field, $payload, $this->decode($rule->criteria));
            $id = DB::table('su_seo_revisions')->insertGetId([
                'entry_id' => $entry->id, 'rule_id' => $rule->id, 'field_key' => $field,
                'payload' => $this->encode($payload), 'findings' => $this->encode($report), 'score' => $report['score'],
                'previous_values' => $this->encode([$field => $this->values($product, $entry)[$field]]),
                'base_lock_version' => $entry->lock_version, 'created_by' => $actor, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->activity->add($actor, 'draft.manual', ['draft_id' => $id, 'product_id' => $product->id, 'field' => $field]);

            return $id;
        }, 3);
    }

    public function ensureEntry(int $productId): object
    {
        $entry = $this->entry($productId, true);
        if ($entry) {
            return $entry;
        }
        DB::table('su_seo_entries')->upsert([[
            'content_type' => 'product', 'content_id' => $productId,
            'created_at' => now(), 'updated_at' => now(),
        ]], ['content_type', 'content_id'], ['content_id']);

        return $this->entry($productId, true);
    }

    public function scoreIfMissing(int $id, bool $refresh = false): void
    {
        DB::transaction(function () use ($id, $refresh): void {
            $product = Product::query()->lockForUpdate()->find($id);
            if (!$product) {
                return;
            }
            $entry = $this->entry($id, true);
            if ((!$refresh && ($entry->score ?? null) !== null) || !$this->rules->current('product', $product->category_id)) {
                return;
            }
            $this->saveReport($product, $entry ?? $this->ensureEntry($id));
        }, 3);
    }

    public function specificationProof(int $productId, string $name, array $rows): ?string
    {
        $key = (string) config('app.key');

        return $rows && $key !== '' ? hash_hmac('sha256', $this->encode([$productId, $name, $rows]), $key) : null;
    }

    public function saveVerifiedSpecifications(Product $product, ?string $proof, bool $isNew): void
    {
        $expected = $this->specificationProof($isNew ? 0 : (int) $product->id, $product->name, $product->specifications ?? []);
        $rule = $this->rules->current('product', $product->category_id);
        if (!$proof || !$expected || !hash_equals($expected, $proof) || !$rule) {
            return;
        }

        $entry = $this->ensureEntry($product->id);
        $report = $this->candidateReport($product, [], true);
        $reviews = [];
        foreach ($report['groups']['specifications']['checks'] ?? [] as $check) {
            if ($check['state'] === 'passed' && in_array($check['key'], Scorecard::MANUAL, true)) {
                $reviews['specifications.'.$check['key']] = 'passed';
            }
        }
        $this->saveReport($product, $entry, [
            'reviews' => $reviews, 'review_basis' => $this->reviewBasis($product, $entry),
        ], (int) $rule->id);
    }

    public function candidateReport(Product $product, array $fields, bool $verifiedSpecifications = false): array
    {
        $candidate = clone $product;
        $entry = $this->entry((int) $product->id) ?? (object) ['id' => 0, 'focus_phrase' => null];
        $entry = clone $entry;
        foreach (['name', 'category_id', 'short_description', 'detailed_description', 'specifications'] as $key) {
            if (array_key_exists($key, $fields)) {
                $candidate->{$key} = $fields[$key];
            }
        }
        foreach (['meta_title', 'meta_description'] as $key) {
            if (array_key_exists($key, $fields)) {
                $entry->{$key} = $fields[$key];
            }
        }
        $rule = $this->rules->current('product', $candidate->category_id);
        if (!$rule) {
            return ['score' => null, 'groups' => []];
        }

        return $this->score($candidate, $entry, null, [], $this->decode($rule->criteria), $verifiedSpecifications);
    }

    public function currentReport(Product $product, ?object $entry = null, ?array $reviews = null): array
    {
        $rule = $this->rules->current('product', $product->category_id);
        if (!$rule) {
            return ['score' => null, 'band' => 'Unscored', 'groups' => [], 'rule_id' => null];
        }
        $entry ??= $this->entry($product->id) ?? (object) ['id' => 0, 'focus_phrase' => null];

        if ($reviews === null) {
            $reviews = (int) ($entry->rule_id ?? 0) === (int) $rule->id
                ? $this->validReviews($this->decode($entry->findings ?? null), $this->reviewBasis($product, $entry)) : [];
        }

        return $this->score($product, $entry, null, ['reviews' => $reviews], $this->decode($rule->criteria))
            + ['rule_id' => $rule->id];
    }

    private function draftPayload(Product $product, object $entry, string $field, string $text, ?string $path, int $ruleId): array
    {
        $links = $field === 'detailed_description' ? $this->productLinks($product) : [];
        $basis = $this->reviewBasis($product, $entry, $field, $text.$this->html->linkSection($links));
        $reviews = (int) $entry->rule_id === $ruleId
            ? $this->validReviews($this->decode($entry->findings), $basis) : [];

        return ['text' => $text, 'reviews' => $reviews, 'review_basis' => $basis, 'asset_path' => $path, 'internal_links' => $links];
    }

    private function productLinks(Product $product): array
    {
        if (!$product->category_id || !$product->category) {
            return [];
        }

        $category = $product->category;
        $links = [['title' => $category->name, 'href' => StorefrontUrls::path(route('frontend.categories.show', $category->slug, false))]];
        $related = Product::query()->where('is_active', true)->where('category_id', $product->category_id)
            ->where('id', '<>', $product->id)->orderByDesc('id')->first(['name','slug']);
        if ($related) {
            $links[] = ['title' => $related->name, 'href' => StorefrontUrls::path(route('frontend.products.show', $related->slug, false))];
        }

        return $links;
    }

    public function reviewBasis(Product $product, object $entry, ?string $field = null, ?string $text = null): array
    {
        $values = $this->values($product, $entry);
        if ($field !== null && $text !== null) {
            $values[$field] = $text;
        }
        $basis = [];
        foreach ($values as $key => $value) {
            $basis[$key] = hash('sha256', $this->encode([$product->name, $this->scorecard->plain($value)]));
        }
        $basis['specifications'] = hash('sha256', $this->encode($this->specifications($product)));

        return $basis;
    }

    public function saveReport(Product $product, object $entry, array $payload = [], ?int $draftRuleId = null): void
    {
        $rule = $this->rules->current('product', $product->category_id);
        $ruleId = $rule ? (int) $rule->id : null;
        $basis = $this->reviewBasis($product, $entry);
        $saved = $this->decode($entry->findings);
        $previous = $ruleId !== null && (int) $entry->rule_id === $ruleId
            ? $this->validReviews($saved, $basis) : [];
        $incoming = $ruleId !== null && $draftRuleId === $ruleId
            ? $this->validReviews($payload, $basis) : [];
        $reviews = array_replace($previous, $incoming);
        $report = $this->currentReport($product, $entry, $reviews);
        DB::table('su_seo_entries')->where('id', $entry->id)->update([
            'score' => $report['score'], 'rule_id' => $report['rule_id'],
            'findings' => $this->encode($report + ['reviews' => $reviews, 'review_basis' => $basis]),
            'scored_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function validReviews(array $payload, array $basis): array
    {
        return array_filter($payload['reviews'] ?? [], function ($key) use ($payload, $basis) {
            $field = explode('.', $key, 2)[0];

            return isset($basis[$field], $payload['review_basis'][$field])
                && hash_equals($basis[$field], $payload['review_basis'][$field]);
        }, ARRAY_FILTER_USE_KEY);
    }

    public function find(int $id, bool $lock = false): object
    {
        $row = $this->query()->where('revisions.id', $id)
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();
        abort_unless($row, 404);

        return $row;
    }

    public function query()
    {
        return DB::table('su_seo_revisions as revisions')->join('su_seo_entries as entries', 'entries.id', '=', 'revisions.entry_id')
            ->where('entries.content_type', 'product')->where('revisions.status', 'draft')
            ->whereIn('revisions.field_key', array_keys(Providers::FIELDS))
            ->select('revisions.*', 'entries.content_id');
    }

    private function entry(int $id, bool $lock = false): ?object
    {
        return DB::table('su_seo_entries')->where(['content_type' => 'product', 'content_id' => $id])
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();
    }

    public function values(Product $product, ?object $entry): array
    {
        $summary = $this->scorecard->plain($product->short_description ?? '');
        $path = $this->images->path($product->thumbnail);
        $alt = $path && $entry
            ? DB::table('su_seo_image_alt')->where(['entry_id' => $entry->id, 'asset_key' => $this->images->key($path)])->value('alt_text')
            : null;
        return [
            'image_alt' => $alt ?? '',
            'meta_title' => ProductMetaTitle::forProduct($entry->meta_title ?? null, $product->name),
            'meta_description' => $entry?->meta_description ?? ($summary ?: $product->name),
            'short_description' => $product->short_description ?? '',
            'detailed_description' => $product->detailed_description ?? '',
        ];
    }

    private function specifications(Product $product): array
    {
        return array_column((new ProductSpecifications)->rows($product), 'value', 'name');
    }

    private function score(Product $product, object $entry, ?string $field, array $draft, array $criteria, bool $verifiedSpecifications = false): array
    {
        $values = $this->values($product, $entry);
        if ($field !== null) {
            $values[$field] = $draft['formatted_html'] ?? ($draft['text'].$this->html->linkSection($draft['internal_links'] ?? []));
        }
        $specifications = new ProductSpecifications;
        $rows = $specifications->rows($product);
        $specs = array_column($rows, 'value', 'name');
        $required = $criteria['parameters']['specifications']['required_fields'] ?? [];
        $missing = $specifications->missing($rows, $required);

        $images = DB::table('su_media')->where('product_id', $product->id)->where('type', 'image')
            ->pluck('file_path')->push($product->thumbnail)->filter()->map(fn ($path) => $this->imageKey($path))->unique();
        $altRows = DB::table('su_seo_image_alt')->where('entry_id', $entry->id)->get();
        if ($field === 'image_alt' && !empty($draft['asset_path'])) {
            $key = $this->images->key($draft['asset_path']);
            $altRows = $altRows->reject(fn ($row) => $row->asset_key === $key);
            $altRows->push((object) ['asset_reference' => $draft['asset_path'], 'is_decorative' => false, 'alt_text' => $draft['text']]);
        }
        $alt = $altRows->filter(fn ($row) => $row->is_decorative || filled($row->alt_text))
            ->groupBy(fn ($row) => $this->imageKey($row->asset_reference));
        $names = array_keys(Providers::FIELDS);
        $contentSignals = [];
        foreach (array_intersect($names, ['short_description', 'detailed_description']) as $contentField) {
            $contentSignals[$contentField] = $this->markup($values[$contentField]);
        }
        $copy = new ProductCopy($this->rules, $this->html, $this->scorecard);
        $sections = $copy->sections($values['detailed_description']);
        $requiredSections = $criteria['parameters']['detailed_description']['required_sections'] ?? [];
        $coveredSections = array_filter($requiredSections, fn ($section) => in_array($copy->key($section), $sections, true));
        $normalTitle = mb_strtolower(trim($values['meta_title']));
        $titlePrefix = strtr($normalTitle, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $sameTitle = DB::table('su_seo_entries')->where('content_type', 'product')->where('id', '<>', $entry->id)
            ->whereNotNull('published_at')->whereRaw("LOWER(TRIM(meta_title)) LIKE ? ESCAPE '!'", [$titlePrefix.'%'])
            ->select('meta_title')->cursor()
            ->contains(fn ($row) => mb_strtolower(ProductMetaTitle::clean($row->meta_title)) === $normalTitle);
        $sameDefault = Product::where('is_active', true)->where('id', '<>', $product->id)
            ->whereRaw('LOWER(TRIM(name)) = ?', [$normalTitle])->exists();

        return $this->scorecard->evaluate($criteria, $values, [
            'subject' => $product->name, 'focus_phrase' => $entry->focus_phrase,
            'spec_count' => count($specs), 'missing_specs' => $missing, 'verified_specs' => $verifiedSpecifications,
            'specs_from_product' => true,
            'product_topic' => true, 'product_fact_values' => array_values($specs),
            'unique_title' => !$sameTitle && !$sameDefault, 'field' => $contentSignals,
            'verified_product_sections' => $coveredSections,
            'images' => $images->count(), 'images_with_alt' => $images->intersect($alt->keys())->count(),
            'longest_alt' => $alt->only($images->all())->flatten(1)->max(fn ($row) => mb_strlen($row->alt_text ?? '')) ?? 0,
        ], $draft['reviews'] ?? []);
    }

    private function imageKey(string $reference): string
    {
        $path = parse_url($reference, PHP_URL_PATH) ?: $reference;
        $path = preg_replace('~^/?public/~', '', $path);
        return str_contains($path, '/') ? ltrim($path, '/') : 'uploads/products/images/'.$path;
    }

    private function markup(string $value): array
    {
        $doc = new DOMDocument();
        if ($value !== '') {
            @$doc->loadHTML('<?xml encoding="UTF-8">'.$value, LIBXML_NONET);
        }

        $links = [];
        foreach ($doc->getElementsByTagName('a') as $anchor) {
            $href = trim($anchor->getAttribute('href'));
            if ($href === '' || str_starts_with($href, '#')) {
                continue;
            }
            $parts = parse_url($href);
            if ($parts === false) {
                $links[$href] = false;
                continue;
            }

            $base = parse_url(config('app.url') ?: '') ?: [];
            $host = $parts['host'] ?? null;
            $scheme = strtolower($parts['scheme'] ?? '');
            if (($host && strcasecmp($host, $base['host'] ?? '') !== 0) || in_array($scheme, ['mailto', 'tel'], true)) {
                continue;
            }
            if ($scheme !== '' && !in_array($scheme, ['http', 'https'], true)) {
                $links[$href] = false;
                continue;
            }
            if (!isset($parts['path']) && !$host) {
                continue;
            }

            $path = '/'.trim($parts['path'] ?? '', '/');
            $prefix = '/'.trim($base['path'] ?? '', '/');
            if ($prefix !== '/' && ($path === $prefix || str_starts_with($path, $prefix.'/'))) {
                $path = substr($path, strlen($prefix)) ?: '/';
            }
            $links[$path] = $this->isPublishedPath($path);
        }

        return [
            'links' => count($links), 'valid_links' => count(array_filter($links)),
            'invalid_links' => count(array_filter($links, fn ($valid) => !$valid)),
            'has_headings' => $doc->getElementsByTagName('h2')->length > 0 || $doc->getElementsByTagName('h3')->length > 0,
            'inline_images' => $doc->getElementsByTagName('img')->length,
        ];
    }

    private function isPublishedPath(string $path): bool
    {
        if (in_array($path, ['/', '/categories', '/products', '/blog', '/about', '/contact'], true)) {
            return true;
        }
        if (!preg_match('~^/(product|categories|blog|pages)/([^/]+)$~D', $path, $match)) {
            return false;
        }
        $slug = rawurldecode($match[2]);
        return match ($match[1]) {
            'product' => Product::where('is_active', true)->where('slug', $slug)->exists(),
            'categories' => DB::table('su_product_categories')->where('slug', $slug)->exists(),
            'blog' => DB::table('su_blog_posts')->where('is_published', true)->where('published_at', '<=', now())->where('slug', $slug)->exists(),
            'pages' => DB::table('su_pages')->where('is_active', true)->where('slug', $slug)->exists(),
        };
    }

    private function decode(?string $value): array
    {
        return $value ? json_decode($value, true, 512, JSON_THROW_ON_ERROR) : [];
    }

    private function encode(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
