<?php

namespace App\Services\AiSeo;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class BlogEditorSeo
{
    public const FIELDS = [
        'title' => 'Post title',
        'excerpt' => 'Excerpt',
        'content' => 'Full content',
        'meta_title' => 'Meta title',
        'meta_description' => 'Meta description',
    ];
    private const META = ['meta_title', 'meta_description'];

    public function __construct(
        private ContentSeo $content, private ContentHtml $html, private Scorecard $scorer, private AiSeoStatus $status
    ) {}

    public function ready(): bool
    {
        return $this->status->enabled() && Schema::hasTable('su_seo_entries') && Schema::hasTable('su_ai_seo_rules')
            && Schema::hasTable('su_ai_seo_examples') && Schema::hasTable('su_seo_revisions') && Schema::hasTable('su_ai_seo_activity');
    }

    public function panel(?object $post): array
    {
        $enabled = $this->ready();
        $meta = $enabled ? $this->stored($post?->id) : $this->stored(null);
        $title = (string) ($post?->title ?? '');
        $body = BlogResponseText::legacyArticle((string) ($post?->content ?? ''), $title);
        $excerpt = (string) ($post?->excerpt ?? '');
        $item = (object) ['id' => $post?->id, 'title' => $title, 'content' => $body, 'excerpt' => $excerpt,
            'banner' => $post?->banner ?? null, 'thumbnail' => $post?->thumbnail ?? null];
        $preview = $this->preview($item, $meta);

        return [
            'enabled' => $enabled, 'meta' => $meta, 'fingerprint' => $this->fingerprint($meta), 'preview' => $preview,
            'report' => $enabled && $post ? $this->content->editorReport('blog', $item, $preview) : null,
        ];
    }

    public function listScores(iterable $posts): array
    {
        if (!$this->ready()) {
            return [];
        }

        $result = [];
        foreach ($posts as $post) {
            $result[$post->id] = $this->content->editorReport('blog', $post)['score'];
        }

        return $result;
    }

    public function suggestions(?int $id): array
    {
        return $this->ready() ? $this->content->blogLinks($id) : [];
    }

    public function score(array $input): array
    {
        $item = $this->item($input);

        return $this->content->editorReport('blog', $item, $this->preview($item, $input));
    }

    public function generate(array $input, string $field): array
    {
        [$item, $context] = $this->brief($input);
        $copy = $this->content->generateCopy('blog', $item, $field, [
            'current_text' => (string) ($input[$field] ?? ''),
            'blog_headline' => $field === 'title',
            'field_checks_to_improve' => array_values(array_filter(
                $this->score($input)['groups'][$field]['checks'] ?? [],
                fn ($check) => $check['state'] === 'failed'
            )),
            'request' => $field === 'title' ? 'Write an article headline for the post itself.' : 'Draft the selected blog field only.',
        ] + $context);

        $value = match ($field) {
            'content' => $this->html->clean($copy['text']),
            default => trim($copy['text']),
        };
        if ($value === '') {
            throw ValidationException::withMessages(['field' => 'The provider returned an empty suggestion. Try again.']);
        }

        return ['value' => $value, 'preview' => $this->scorer->plain($value), 'provider' => Providers::LABELS[$copy['provider']],
            'current_report' => $this->score($input), 'report' => $this->score([$field => $value] + $input)];
    }

    public function generatePackage(array $input): array
    {
        [$item, $context] = $this->brief($input);
        $copy = $this->content->generateCopy('blog', $item, 'content', [
            'current_text' => $item->content, 'blog_package' => true,
            'blog_generate_title' => trim((string) ($input['title'] ?? '')) === '',
        ] + $context);
        $fields = $copy['validated'];
        if (trim((string) ($input['title'] ?? '')) !== '') {
            unset($fields['title']);
        }
        $score = $this->score($fields + $input);

        return ['fields' => $fields, 'current_report' => $this->score($input), 'report' => $score, 'provider' => Providers::LABELS[$copy['provider']]];
    }

    public function repair(array $input): array
    {
        $item = $this->item($input);
        $value = $this->content->repairBlog($item);

        return ['value' => $value];
    }

    private function brief(array $input): array
    {
        $item = $this->item($input);
        $brief = trim((string) ($input['brief'] ?? ''));
        $body = $this->scorer->plain($item->content);
        $sources = $input['source_references'] ?? [];
        if ($item->title === '' && $brief === '' && $body === '' && $item->excerpt === '' && !$sources) {
            throw ValidationException::withMessages(['brief' => 'Add an article topic, title, excerpt, or some content first.']);
        }
        if ($item->title === '') {
            $first = $sources[0] ?? [];
            $sourceTopic = ($first['name'] ?? '') ?: $this->scorer->plain($first['text'] ?? '');
            $item->title = Str::limit($brief !== '' ? $brief : ($body ?: ($item->excerpt ?: $sourceTopic)), 200, '');
        }

        return [$item, ['editor_brief' => $brief, 'article_excerpt' => $item->excerpt, 'article_context' => mb_substr($body, 0, 4500), 'source_references' => $sources]];
    }

    public function saveMetadata(int $post, int $actor, array $values): void
    {
        if (!isset($values['seo_baseline'])) {
            return;
        }
        if (!$this->ready()) {
            throw ValidationException::withMessages(['seo' => 'AI SEO is unavailable. Reload the editor before saving.']);
        }
        $desired = [];
        foreach (self::META as $field) {
            $key = 'seo_'.$field;
            if (array_key_exists($key, $values)) {
                $desired[$field] = trim(strip_tags((string) $values[$key]));
            }
        }
        if ($desired === []) {
            return;
        }

        DB::transaction(function () use ($post, $actor, $values, $desired): void {
            $item = $this->content->item('blog', $post, true);
            $saved = $this->stored($post);
            if (!hash_equals($this->fingerprint($saved), $values['seo_baseline'])) {
                throw ValidationException::withMessages(['seo' => 'This post’s SEO metadata changed. Reload the editor before saving.']);
            }
            foreach ($desired as $field => $text) {
                if ($text === $saved[$field]) {
                    continue;
                }
                $id = $this->content->create('blog', $item, $field, $text, $actor, $text === '');
                $revision = $this->content->revision('blog', $post, $id);
                $this->content->change('blog', $post, $id, $actor, hash('sha256', $revision->payload), false);
            }
        }, 3);
    }

    private function stored(?int $id): array
    {
        $entry = $id ? $this->content->entry('blog', $id)->first(['meta_title', 'meta_description']) : null;

        return ['meta_title' => $entry->meta_title ?? '', 'meta_description' => $entry->meta_description ?? ''];
    }

    private function fingerprint(array $metadata): string
    {
        return hash('sha256', json_encode($metadata, JSON_THROW_ON_ERROR));
    }

    private function item(array $input): object
    {
        $id = isset($input['post_id']) ? (int) $input['post_id'] : null;
        $saved = $id ? $this->content->item('blog', $id) : null;
        $title = trim((string) ($input['title'] ?? ''));

        return (object) [
            'id' => $id, 'title' => $title,
            'excerpt' => trim((string) ($input['excerpt'] ?? '')), 'content' => BlogResponseText::legacyArticle((string) ($input['content'] ?? ''), $title),
            'banner' => !empty($input['has_new_cover']) ? 'selected-upload' : ($saved?->banner ?? null),
            'thumbnail' => $saved?->thumbnail ?? null,
        ];
    }

    private function preview(object $item, array $metadata): array
    {
        $title = trim((string) ($metadata['meta_title'] ?? ''));
        $description = trim((string) ($metadata['meta_description'] ?? ''));

        return [
            'meta_title' => $title !== '' ? $title : ($item->title !== '' ? $item->title.' - Glowgirl Skincare Kenya Blog' : ''),
            'meta_description' => $description !== '' ? $description : ($item->excerpt ?: Str::limit($this->scorer->plain($item->content), 160)),
        ];
    }
}
