<?php

namespace App\Services\AiSeo;

use App\Services\StorefrontCatalogCache;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use RuntimeException;

final class ContentSeo
{
    public const TABLES = ['blog' => 'su_blog_posts', 'category' => 'su_product_categories', 'page' => 'su_pages'];
    public const FIELDS = [
        'blog' => ['meta_title','meta_description','excerpt','content'],
        'category' => ['meta_title','meta_description','description'],
        'page' => ['meta_title','meta_description','content'],
    ];

    public function __construct(private Rules $rules, private Providers $providers, private Scorecard $scorecard,
        private ContentHtml $html, private Activity $activity, private AiSeoStatus $status) {}

    public function published(string $kind, int $id): ?object
    {
        return $this->status->enabled() ? $this->entry($kind, $id)->whereNotNull('published_at')->first() : null;
    }

    public function item(string $kind, int $id, bool $lock = false): object
    {
        $record = DB::table(self::TABLES[$kind])->where('id', $id)->when($lock, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($record, 404);

        return $record;
    }

    public function entry(string $kind, int $id)
    {
        return DB::table('su_seo_entries')->where(['content_type' => $kind, 'content_id' => $id]);
    }

    public function view(string $kind, object $item): array
    {
        $entry = isset($item->id) ? $this->entry($kind, $item->id)->first() : null;
        $title = $item->title ?? $item->name ?? '';
        $body = $item->content ?? $item->description ?? '';
        return array_intersect_key([
            'meta_title' => $kind === 'page' ? ($item->meta_title ?: $title) : ($entry?->meta_title ?: ($kind === 'blog' && $title !== '' ? $title.' - Glowgirl Skincare Kenya Blog' : $title)),
            'meta_description' => $kind === 'page' ? ($item->meta_description ?? '') : ($entry?->meta_description ?: (($item->excerpt ?? '') ?: ($kind === 'blog' ? Str::limit($this->scorecard->plain($body), 160) : ''))),
            'excerpt' => $item->excerpt ?? '', 'content' => $body, 'description' => $body,
        ], array_flip(self::FIELDS[$kind]));
    }

    public function links(string $kind, int $id): array
    {
        $item = $this->item($kind, $id);

        return $kind === 'category' ? $this->latestCategoryProducts($id) : $this->linksFor($kind, $item);
    }

    public function blogLinks(?int $id): array
    {
        $item = $id ? $this->item('blog', $id) : (object) ['title' => 'skincare products'];
        $suggested = $this->linksFor('blog', $item);
        $links = array_merge($this->articleLinks($item, $suggested), $suggested);

        return array_values(array_slice(array_column($links, null, 'href'), 0, 12, true));
    }

    private function linksFor(string $kind, object $item): array
    {
        $context = ($item->title ?? $item->name ?? '').' '.mb_substr(
            $this->scorecard->plain($item->excerpt ?? $item->description ?? $item->content ?? ''), 0, 500
        );
        $tokens = array_unique(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($context), -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $tokens = array_values(array_filter($tokens, fn ($word) => mb_strlen($word) >= 4
            && !in_array($word, ['this','that','your','with','from','store','glowgirl','shop','products'], true)));
        $links = [];
        foreach ([
            'category' => ['su_product_categories','name','frontend.categories.show',null],
            'blog' => ['su_blog_posts','title','frontend.blog.show','is_published'],
            'page' => ['su_pages','title','frontend.pages.show','is_active'],
            'product' => ['su_products','name','frontend.products.show','is_active'],
        ] as $type => [$table,$label,$route,$column]) {
            if ($type === 'product' && $kind !== 'blog') {
                continue;
            }
            $query = DB::table($table)->when($column, fn ($q) => $q->where($column, true))
                ->when($type === 'blog', fn ($q) => $q->where('published_at', '<=', now()))
                ->when($type === $kind && isset($item->id), fn ($q) => $q->where('id', '<>', $item->id))->orderByDesc('id')->limit(16);
            foreach ($query->whereNotNull($label)->where($label, '<>', '')->whereNotNull('slug')->where('slug', '<>', '')->get([$label,'slug','id']) as $row) {
                $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($row->{$label}), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $links[] = ['title' => $row->{$label}, 'kind' => $type, 'id' => $row->id, 'href' => StorefrontUrls::path(route($route, $row->slug, false)),
                    'relevance' => count(array_intersect(array_unique($words), $tokens))];
            }
        }
        usort($links, fn ($a, $b) => $b['relevance'] <=> $a['relevance']);
        return array_slice($links, 0, 12);
    }

    public function editorReport(string $kind, object $item, array $provided = []): array
    {
        $rule = $this->rules->current($kind);
        if (!$rule) {
            return ['score' => null, 'band' => 'Unscored', 'groups' => []];
        }

        return $this->score($kind, $item, null, '', $rule, [], $provided);
    }

    public function generateCopy(string $kind, object $item, string $field, array $context = []): array
    {
        $rule = $this->rules->current($kind);
        if (!$rule) {
            $this->reject('Load a scoring profile for this content type.');
        }
        $value = $context['current_text'] ?? $this->view($kind, $item)[$field];
        $sourceField = ($context['blog_headline'] ?? false) ? 'meta_title' : $field;
        $examples = DB::table('su_ai_seo_examples')->where('content_type', $kind)->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('field_key')->orWhere('field_key', $sourceField))->latest('id')->limit(3)
            ->pluck('example_text')->map(fn ($example) => mb_substr($example, 0, 1200))->all();
        $links = $this->linksFor($kind, $item);
        $criteria = json_decode($rule->criteria, true, 512, JSON_THROW_ON_ERROR);
        $package = $kind === 'blog' && $field === 'content' && !empty($context['blog_package']);
        $references = $kind === 'blog' && $field === 'content' ? $this->articleLinks($item, $links) : $links;
        $phones = $kind === 'blog' && $field === 'content'
            ? (new BlogPhoneCatalogue)->select(
                ($item->title ?? '').' '.($context['editor_brief'] ?? ''),
                (int) ($criteria['parameters']['content']['min_inline_images'] ?? 0) > 0
            ) : [];
        $categoryArticle = $kind === 'category' && $field === 'description';
        if ($categoryArticle) {
            $references = $this->latestCategoryProducts((int) $item->id);
        }
        $validate = null;
        if ($kind === 'blog' && ($package || in_array($field, self::FIELDS['blog'], true))) {
            $validate = fn (string $text) => $this->validateBlogCopy(
                $text, $item, $field, $rule, $criteria, $references, $phones, $package,
                (bool) ($context['blog_generate_title'] ?? false)
            );
        }
        if ($categoryArticle) {
            $validate = function (string $text) use ($item, $rule, $references) {
                $issues = StoreWriting::issues($text);
                $body = (new BlogArticleFormatter($this->html))->article($text, $references, count($references), $item->name);
                $report = $this->score('category', $item, 'description', $body, $rule);
                $issues = [...$issues, ...StoreWriting::scoreIssues($report, ['description'])];
                if ($issues) {
                    throw new ProductCopyMismatch($issues);
                }

                return ['description' => $body];
            };
        }
        $targets = $package ? array_intersect_key($criteria['parameters'], array_flip(['meta_title', 'meta_description', 'excerpt', 'content']))
            : ($criteria['parameters'][$sourceField] ?? []);
        if ($categoryArticle) {
            $targets['required_sections'] = array_map(fn ($text) => ucfirst(str_replace('_', ' ', $text)), $targets['required_sections'] ?? []);
        }
        $generated = $this->providers->generate($sourceField, [
            'content_type' => $kind, 'category_article' => $categoryArticle,
            'store_context' => $kind === 'blog' ? [
                'audience' => 'Kenya', 'business' => 'Glowgirl Skincare Kenya', 'website' => url('/'),
                'catalogue_phone_names' => array_column($phones, 'title'),
            ] : [],
            'target' => $item->title ?? $item->name ?? '',
            'current_text' => mb_substr($this->scorecard->plain($value), 0, 3500),
            'editorial_targets' => $targets,
            'writing_examples_only' => $examples,
            'published_links_for_editor' => array_column($references, 'title'),
        ] + $context, null, $validate);

        if ($package) {
            $generated['text'] = $generated['validated']['content'];
        } elseif ($validate) {
            $generated['text'] = $generated['validated'][$field];
        } elseif ($this->rich($field)) {
            $related = array_slice(array_values(array_filter($links, fn ($link) => $link['relevance'] > 0)), 0, 2);
            $generated['text'] = $this->html->paragraphs($generated['text']).$this->html->linkSection($related);
        }

        return $generated;
    }

    private function latestCategoryProducts(int $category): array
    {
        return DB::table('su_products as product')->where('product.is_active', true)
            ->where(fn ($query) => $query->where('product.category_id', $category)
                ->orWhereExists(fn ($pivot) => $pivot->selectRaw('1')->from('su_product_category')
                    ->whereColumn('su_product_category.product_id', 'product.id')->where('su_product_category.category_id', $category)))
            ->whereNotNull('product.slug')->where('product.slug', '<>', '')
            ->orderByDesc('product.created_at')->orderByDesc('product.id')->limit(5)
            ->get(['product.name', 'product.slug'])->map(fn ($product) => [
                'title' => $product->name,
                'href' => StorefrontUrls::path(route('frontend.products.show', $product->slug, false)),
            ])->all();
    }

    public function repairBlog(object $item): string
    {
        $rule = $this->rules->current('blog');
        $criteria = $rule ? json_decode($rule->criteria, true, 512, JSON_THROW_ON_ERROR) : [];
        $links = $this->articleLinks($item, $this->linksFor('blog', $item));

        return (new BlogArticleFormatter($this->html))->previousDraft($item->content, $links, $this->linkTarget($criteria));
    }

    private function validateBlogCopy(
        string $text, object $item, string $field, object $rule, array $criteria, array $references,
        array $phones, bool $package, bool $generateTitle
    ): array {
        $fields = $package ? $this->validatePackage($text) : [$field => $text];
        $policyIssues = StoreWriting::issues(implode("\n", $fields));
        if ($policyIssues) {
            throw new BlogCriteriaMismatch($policyIssues);
        }
        if ($package && $generateTitle) {
            $item = clone $item;
            $item->title = $fields['title'];
        }
        if (array_key_exists('content', $fields)) {
            $body = BlogResponseText::unwrap($fields['content']) ?? $fields['content'];
            $fields['content'] = (new BlogArticleFormatter($this->html))
                ->article($body, $references, $this->linkTarget($criteria), $item->title ?? '', $phones);
            if (!$phones && str_contains($item->content ?? '', '<img')) {
                $images = new DOMDocument;
                @$images->loadHTML('<?xml encoding="UTF-8"><div>'.$this->html->clean($item->content).'</div>', LIBXML_NONET);
                $limit = min(6, max(0, (int) ($criteria['parameters']['content']['min_inline_images'] ?? 0)));
                foreach (array_slice(iterator_to_array($images->getElementsByTagName('img')), 0, $limit) as $image) {
                    $fields['content'] .= '<p>'.$images->saveHTML($image).'</p>';
                }
            }
        }
        if (isset($fields['excerpt']) && mb_strlen($fields['excerpt']) > 500) {
            throw new BlogCriteriaMismatch(['Excerpt exceeds the editor limit of 500 characters']);
        }

        $report = $this->score('blog', $item, null, '', $rule, [], $fields);
        $failures = StoreWriting::scoreIssues($report, array_keys($fields), ['minimum_inline_images']);
        if ($failures) {
            throw new BlogCriteriaMismatch($failures);
        }

        return $fields;
    }

    private function validatePackage(string $text): array
    {
        $values = json_decode($text, true, 8, JSON_THROW_ON_ERROR);
        if (!is_array($values)) {
            throw new RuntimeException('The blog draft has an invalid format.');
        }

        $limits = ['title' => 255, 'meta_title' => 160, 'meta_description' => 255, 'excerpt' => 500, 'content' => 8500];
        $validated = [];
        foreach ($limits as $field => $max) {
            $value = is_string($values[$field] ?? null) ? trim($values[$field]) : '';
            if ($value === '' || mb_strlen($value) > $max || strip_tags($value) !== $value) {
                throw new BlogCriteriaMismatch([(BlogEditorSeo::FIELDS[$field] ?? $field).' must be plain text between 1 and '.$max.' characters']);
            }
            $validated[$field] = $value;
        }

        return $validated;
    }

    private function articleLinks(object $item, array $suggestions): array
    {
        $links = array_values(array_filter($suggestions, fn ($link) => $link['relevance'] > 0));
        $topic = ($item->title ?? '').' '.mb_substr($this->scorecard->plain($item->content ?? ''), 0, 600);
        if (!$links && preg_match('/\b(glowgirl|moto|smartphones?|phones?|handsets?|android|razr|5g)\b/iu', $topic)) {
            $links[] = ['title' => 'skincare catalog', 'href' => StorefrontUrls::path(route('frontend.products', [], false)),
                'aliases' => ['skincare products', 'phone catalogue', 'available skincare products']];
            $links[] = ['title' => 'store categories', 'href' => StorefrontUrls::path(route('frontend.categories', [], false)),
                'aliases' => ['product categories', 'store categories']];
        }
        $links[] = ['title' => 'Glowgirl Skincare Kenya', 'href' => StorefrontUrls::path(route('frontend.home', [], false)), 'aliases' => []];
        $links[] = ['title' => 'store blog', 'href' => StorefrontUrls::path(route('frontend.blog', [], false)), 'aliases' => ['store blog', 'more buying guides']];

        return $links;
    }

    private function linkTarget(array $criteria): int
    {
        return min(6, max(0, (int) ($criteria['parameters']['content']['min_internal_links'] ?? 2)));
    }

    public function create(string $kind, object $item, string $field, ?string $text, int $actor, bool $reset = false): int
    {
        $rule = $this->rules->current($kind);
        if (!$rule) $this->reject('Load a scoring profile for this content type.');
        $value = $this->view($kind, $item)[$field];
        $generated = $text === null ? $this->generateCopy($kind, $item, $field) : null;
        $text ??= $generated['text'];
        $reset = $reset && $kind === 'blog' && in_array($field, ['meta_title', 'meta_description'], true) && $text === '';

        return DB::transaction(function () use ($kind, $item, $field, $value, $text, $generated, $actor, $rule, $reset) {
            $item = $this->item($kind, $item->id, true);
            if ($this->view($kind, $item)[$field] !== $value) $this->reject('The saved field changed during drafting.');
            DB::table('su_seo_entries')->upsert([[
                'content_type' => $kind, 'content_id' => $item->id, 'created_at' => now(), 'updated_at' => now(),
            ]], ['content_type','content_id'], ['content_id']);
            $entry = $this->entry($kind, $item->id)->lockForUpdate()->first();
            $text = $reset ? '' : $this->validated($field, $text);
            $report = $this->score($kind, $item, $field, $text, $rule);
            $payload = $reset ? ['text' => '', 'reset' => true] : ['text' => $text];
            $revision = DB::table('su_seo_revisions')->insertGetId([
                'entry_id' => $entry->id, 'rule_id' => $rule->id, 'field_key' => $field,
                'provider' => $generated['provider'] ?? null, 'model' => $generated['model'] ?? null,
                'base_lock_version' => $entry->lock_version, 'created_by' => $actor,
                'payload' => $this->json($payload), 'previous_values' => $this->json(['before'=>$value]),
                'findings' => $this->json($report), 'score' => $report['score'], 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->activity->add($actor, 'content.draft_created', ['content_type'=>$kind,'content_id'=>$item->id,'revision_id'=>$revision]);
            return $revision;
        }, 3);
    }

    public function revision(string $kind, int $id, int $rev, bool $lock = false): object
    {
        $row = DB::table('su_seo_revisions as r')->join('su_seo_entries as e','e.id','=','r.entry_id')
            ->where(['e.content_type'=>$kind,'e.content_id'=>$id,'r.id'=>$rev])->whereIn('r.field_key',self::FIELDS[$kind])
            ->select('r.*')->when($lock, fn($q)=>$q->lockForUpdate())->first();
        abort_unless($row,404);
        return $row;
    }

    public function review(string $kind, int $id, int $rev, string $text, array $decisions = []): void
    {
        DB::transaction(function () use ($kind,$id,$rev,$text,$decisions) {
            $item=$this->item($kind,$id,true);
            $row=$this->revision($kind,$id,$rev,true);
            abort_unless($row->status==='draft',409);
            $rule=DB::table('su_ai_seo_rules')->find($row->rule_id);
            if (!$rule) $this->reject('The scoring profile is unavailable.');
            $value=$this->validated($row->field_key,$text);
            $reviews=[];
            $base=$this->score($kind,$item,$row->field_key,$value,$rule);
            foreach ($base['groups'] as $group => $section) {
                foreach ($section['checks'] as $check) {
                    $decision=$decisions[$group][$check['key']] ?? null;
                    if (in_array($check['key'],Scorecard::MANUAL,true) && in_array($decision,['passed','failed'],true)) {
                        $reviews[$group.'.'.$check['key']]=$decision;
                    }
                }
            }
            $report=$this->score($kind,$item,$row->field_key,$value,$rule,$reviews);
            DB::table('su_seo_revisions')->where('id',$rev)->update([
                'payload'=>$this->json(['text'=>$value,'reviews'=>$reviews]),'findings'=>$this->json($report),'score'=>$report['score'],'updated_at'=>now(),
            ]);
        },3);
    }

    public function change(string $kind, int $id, int $rev, int $actor, ?string $hash, bool $undo): void
    {
        DB::transaction(function () use ($kind,$id,$rev,$actor,$hash,$undo) {
            $item=$this->item($kind,$id,true);
            $entry=$this->entry($kind,$id)->lockForUpdate()->first();
            $row=$this->revision($kind,$id,$rev,true);
            $field=$row->field_key;
            $payload=json_decode($row->payload,true,512,JSON_THROW_ON_ERROR);
            $previous=json_decode($row->previous_values,true,512,JSON_THROW_ON_ERROR);
            $meta=$kind!=='page' && in_array($field,['meta_title','meta_description'],true);
            $raw=$meta ? $entry->{$field} : $item->{$field};
            if ($undo) {
                $latest=DB::table('su_seo_revisions')->where(['entry_id'=>$entry->id,'field_key'=>$field,'status'=>'published'])
                    ->orderByDesc('published_at')->orderByDesc('id')->value('id');
                if ((int)$latest!==$rev || !array_key_exists('raw',$previous) || $raw!==($payload['applied']??null)) {
                    $this->reject('This is no longer the latest applied value.');
                }
                $value=$previous['raw'];
            } else {
                $current = $this->view($kind, $item)[$field];
                $before = $previous['before'];
                $legacyDefault = $kind === 'blog' && $meta && $raw === null
                    ? ($field === 'meta_title' ? $item->title : ($item->excerpt ?? ''))
                    : null;
                $sameValue = $current === $before || ($legacyDefault !== null && $legacyDefault === $before);
                if ($row->status !== 'draft' || !hash_equals(hash('sha256', $row->payload), $hash ?? '') || !$sameValue) {
                    $this->reject('The draft or saved field changed. Review a fresh draft.');
                }
                $reset = $kind === 'blog' && $meta && ($payload['reset'] ?? false) && $payload['text'] === '';
                $value = $reset ? null : $this->validated($field, $payload['text']);
                $previous['raw']=$raw;
                $payload['applied']=$value;
            }

            if ($meta) {
                $this->entry($kind,$id)->update([$field=>$value]);
            } else {
                $changes=[$field=>$value];
                if ($kind!=='category') $changes['updated_at']=now();
                DB::table(self::TABLES[$kind])->where('id',$id)->update($changes);
            }
            $this->entry($kind,$id)->update(['published_at'=>now(),
                'published_by'=>$actor,'lock_version'=>$entry->lock_version+1,'updated_at'=>now()]);
            $rule=$this->rules->current($kind);
            if ($rule) {
                $fresh=$this->item($kind,$id);
                $current=$this->view($kind,$fresh)[$field];
                $reviews=$undo ? [] : array_filter(
                    $payload['reviews']??[],fn($key)=>str_starts_with($key,$field.'.'),ARRAY_FILTER_USE_KEY
                );
                $report=$this->score($kind,$fresh,$field,$current,$rule,$reviews);
                $this->entry($kind,$id)->update(['score'=>$report['score'],'findings'=>$this->json($report),
                    'rule_id'=>$rule->id,'scored_at'=>now()]);
            }
            DB::table('su_seo_revisions')->where('id',$rev)->update([
                'status'=>$undo?'undone':'published','payload'=>$this->json($payload),'previous_values'=>$this->json($previous),
                'published_at'=>$row->published_at ?? now(),'published_by'=>$row->published_by ?? $actor,'updated_at'=>now(),
            ]);
            $this->activity->add($actor,$undo?'content.undone':'content.applied',
                ['content_type'=>$kind,'content_id'=>$id,'revision_id'=>$rev]);
            DB::afterCommit(fn()=>StorefrontCatalogCache::invalidate());
        },3);
    }

    public function rich(string $field): bool
    {
        return $field === 'content' || $field === 'description';
    }

    private function validated(string $field, string $text): string
    {
        $value = $this->rich($field) ? $this->html->clean($text) : trim(strip_tags($text));
        $limit = (Providers::FIELDS + Providers::CONTENT_FIELDS)[$field][1];
        $length = $this->rich($field) ? mb_strlen($this->scorecard->plain($value)) : mb_strlen($value);
        if ($value === '' || $length > $limit || mb_strlen($value) > 15000) {
            $this->reject('Enter content within the field limit.');
        }
        return $value;
    }

    private function score(string $kind, object $item, ?string $field, string $text, object $rule, array $reviews = [], array $provided = []): array
    {
        $values = $provided + $this->view($kind, $item);
        if ($field !== null) {
            $values[$field] = $text;
        }
        $subject = $item->title ?? $item->name ?? '';
        if ($kind === 'blog') {
            $values['content'] = BlogResponseText::legacyArticle($values['content'], $subject);
        }
        $cover = $kind === 'blog' && (!empty($item->banner) || !empty($item->thumbnail));
        $signals = ['subject' => $subject, 'blog_topic' => in_array($kind, ['blog', 'category'], true), 'images' => (int) $cover, 'images_with_alt' => (int) ($cover && $subject !== ''),
            'longest_alt' => $cover ? mb_strlen($subject) : 0, 'field' => []];
        foreach (array_intersect(['content','description'],array_keys($values)) as $key) {
            $doc=new DOMDocument;
            @$doc->loadHTML('<?xml encoding="UTF-8">'.($values[$key] ?: '<p></p>'),LIBXML_NONET);
            $links=[];
            foreach ($doc->getElementsByTagName('a') as $anchor) {
                $href=$anchor->getAttribute('href');
                if ($href !== '' && !array_key_exists($href, $links)) $links[$href] = $this->livePath($href);
            }
            if (($kind === 'blog' && $key === 'content') || ($kind === 'category' && $key === 'description')) {
                $signals['verified_blog_sections'] = $this->verifiedBlogSections($doc);
            }
            $images=$doc->getElementsByTagName('img');
            $signals['images'] += $images->length;
            foreach ($images as $image) {
                $alt=trim($image->getAttribute('alt'));
                $signals['images_with_alt']+=(int)($alt!=='');
                $signals['longest_alt']=max($signals['longest_alt'],mb_strlen($alt));
            }
            $signals['field'][$key]=['links'=>count($links),'valid_links'=>count(array_filter($links)),
                'invalid_links'=>count(array_filter($links,fn($ok)=>!$ok)),
                'has_headings'=>$doc->getElementsByTagName('h2')->length>0 || $doc->getElementsByTagName('h3')->length>0,
                'inline_images'=>$images->length];
        }
        $signals['unique_title']=!DB::table('su_seo_entries')->whereNotNull('published_at')
            ->whereRaw('LOWER(meta_title) = ?', [mb_strtolower($values['meta_title'])])
            ->where(fn($q)=>$q->where('content_type','<>',$kind)->orWhere('content_id','<>',($item->id ?? 0)))->exists();
        $criteria = json_decode($rule->criteria, true, 512, JSON_THROW_ON_ERROR);
        if ($kind === 'category') {
            $configured = $criteria['parameters']['description']['min_internal_links'] ?? 0;
            if ($configured) {
                $criteria['parameters']['description']['min_internal_links'] = min($configured, count($this->latestCategoryProducts((int) $item->id)));
            }
        }
        $report = $this->scorecard->evaluate($criteria, $values, $signals, $reviews);
        if ($kind === 'blog' && isset($report['groups']['media']['checks'])) {
            foreach ($report['groups']['media']['checks'] as &$check) {
                if ($check['key'] === 'required_primary_image') {
                    $check['label'] = 'Post image is present';
                }
            }
            unset($check);
        }

        if ($kind === 'blog') {
            $report['band'] = BlogGrade::label($report['score']);
            $report['target'] = BlogGrade::TARGET;
        }

        return $report;
    }

    private function verifiedBlogSections(DOMDocument $document): array
    {
        $sections = [];
        $headings = (new DOMXPath($document))->query('//h2|//h3');
        foreach ($headings as $heading) {
            $title = mb_strtolower(trim($heading->textContent));
            $section = match (true) {
                (bool) preg_match('/^(?:the )?(?:short answer|summary|quick answer|overview)$/u', $title) => 'answer_or_summary',
                (bool) preg_match('/^(?:what to look for|key considerations|main points)$/u', $title) => 'main_sections',
                (bool) preg_match('/^(?:next steps?|what to do next)$/u', $title) => 'next_step',
                default => trim(preg_replace('/[^\p{L}\p{N}]+/u', '_', $title) ?? '', '_'),
            };
            if ($section === '') {
                continue;
            }
            $words = 0;
            for ($node = $heading->nextSibling; $node && !in_array($node->nodeName, ['h2', 'h3'], true); $node = $node->nextSibling) {
                $words += preg_match_all('/[\p{L}\p{N}]+/u', $node->textContent);
            }
            if ($words >= 8) {
                $sections[] = $section;
            }
        }

        return $sections;
    }

    private function livePath(string $href): bool
    {
        $path=parse_url($href,PHP_URL_PATH);
        if (!is_string($path) || !str_starts_with($href,'/') || str_starts_with($href,'//')) return false;
        $path = StorefrontUrls::withoutBase($path);
        if (in_array($path,['/','/categories','/products','/blog','/contact'],true)) return true;
        if (!preg_match('~^/(product|categories|blog|pages)/([^/]+)$~D',$path,$match)) return false;
        $map=['product'=>['su_products','is_active'],'categories'=>['su_product_categories',null],
            'blog'=>['su_blog_posts','is_published'],'pages'=>['su_pages','is_active']];
        [$table,$column]=$map[$match[1]];
        return DB::table($table)->where('slug',rawurldecode($match[2]))->when($column,fn($q)=>$q->where($column,true))
            ->when($match[1]==='blog',fn($q)=>$q->where('published_at','<=',now()))->exists();
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['seo'=>$message]);
    }

    private function json(array $value): string
    {
        return json_encode($value,JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
