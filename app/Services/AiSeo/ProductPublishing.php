<?php

namespace App\Services\AiSeo;

use App\Models\Manage\Products\Product;
use App\Services\StorefrontCatalogCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProductPublishing
{
    public function __construct(
        private ProductDrafts $drafts,
        private ProductImages $images,
        private AiSeoStatus $status,
        private Activity $activity,
        private ContentHtml $html
    ) {}

    public function publish(int $productId, int $revisionId, string $reviewedHash, int $actor): bool
    {
        return DB::transaction(function () use ($productId, $revisionId, $reviewedHash, $actor): bool {
            $this->requireEnabled();
            $product = Product::query()->lockForUpdate()->findOrFail($productId);
            $entry = $this->drafts->ensureEntry($productId);
            $revision = DB::table('su_seo_revisions')->where([
                'id' => $revisionId, 'entry_id' => $entry->id,
            ])->lockForUpdate()->first();
            if (!$revision || !isset(Providers::FIELDS[$revision->field_key])) {
                $this->reject('That draft is unavailable for this product. Open a draft from Revision history.');
            }
            if ($revision->status === 'published') {
                return false;
            }
            if ($revision->status !== 'draft') {
                $this->reject('This revision is no longer a draft. Create a new draft to apply changes.');
            }

            if (!hash_equals(hash('sha256', $revision->payload), $reviewedHash)) {
                $this->reject('The draft changed. Reload it and review the latest version before publishing.');
            }

            $field = $revision->field_key;
            $payload = $this->decode($revision->payload);
            $expected = $this->decode($revision->previous_values)[$field] ?? '';
            $current = $this->drafts->values($product, $entry)[$field];
            if ($field === 'meta_title') {
                $expected = ProductMetaTitle::clean($expected);
                $current = ProductMetaTitle::clean($current);
            }
            if ($current !== $expected || ($field === 'image_alt' && ($payload['asset_path'] ?? null) !== $this->images->path($product->thumbnail))) {
                $this->reject('The saved field or thumbnail changed after this draft was created. Create a fresh draft.');
            }

            $text = $this->drafts->draftText($field, $payload['text'] ?? '');
            if ($field === 'meta_title' && $text !== $payload['text']) {
                $this->reject('Save and rescore the cleaned title before applying it.');
            }
            $snapshot = $this->snapshot($product, $entry, $field, $payload['asset_path'] ?? null);
            $applied = match ($field) {
                'short_description' => $this->safeHtml($text),
                'detailed_description' => $this->safeHtml($text).$this->html->linkSection($payload['internal_links'] ?? []),
                'image_alt' => ['alt_text' => $text, 'is_decorative' => 0],
                default => $text,
            };
            if (in_array($field, ['short_description', 'detailed_description'], true) && isset($payload['formatted_html'])) {
                $applied = $this->html->clean($payload['formatted_html']);
            }
            if ($field === 'short_description' && mb_strlen($applied) > 3000) {
                $this->reject('Shorten this draft so it fits the existing product summary field.');
            }
            $this->write($product, $entry, $field, $payload['asset_path'] ?? null, $applied, $actor);

            $payload['applied_value'] = $applied;
            DB::table('su_seo_revisions')->where('id', $revisionId)->update([
                'status' => 'published', 'payload' => $this->encode($payload), 'previous_values' => $this->encode(['value' => $snapshot]),
                'published_by' => $actor, 'published_at' => now(), 'updated_at' => now(),
            ]);
            $entry = $this->markEntry($entry, $actor);
            $this->drafts->saveReport($product->refresh(), $entry, $payload, (int) $revision->rule_id);
            $this->activity->add($actor, 'draft.published', ['draft_id' => $revisionId, 'product_id' => $productId, 'field' => $field]);
            DB::afterCommit(fn () => StorefrontCatalogCache::invalidate());

            return true;
        }, 3);
    }

    public function undo(int $productId, int $revisionId, int $actor): void
    {
        DB::transaction(function () use ($productId, $revisionId, $actor) {
            $this->requireEnabled();
            $product = Product::query()->lockForUpdate()->findOrFail($productId);
            $entry = $this->drafts->ensureEntry($productId);
            $revision = DB::table('su_seo_revisions')->where([
                'id' => $revisionId, 'entry_id' => $entry->id, 'status' => 'published',
            ])->lockForUpdate()->first();
            abort_unless($revision && isset(Providers::FIELDS[$revision->field_key]), 404);

            $field = $revision->field_key;
            $latest = DB::table('su_seo_revisions')->where([
                'entry_id' => $entry->id, 'status' => 'published', 'field_key' => $field,
            ])->orderByDesc('published_at')->orderByDesc('id')->value('id');
            $payload = $this->decode($revision->payload);
            if ((int) $latest !== $revisionId || !array_key_exists('applied_value', $payload)
                || $this->snapshot($product, $entry, $field, $payload['asset_path'] ?? null) !== $payload['applied_value']) {
                $this->reject('A newer change exists for this field. Undo that change first or create a new draft.');
            }

            $snapshot = $this->decode($revision->previous_values)['value'] ?? null;
            $this->write($product, $entry, $field, $payload['asset_path'] ?? null, $snapshot, $actor);
            DB::table('su_seo_revisions')->where('id', $revisionId)->update(['status' => 'undone', 'updated_at' => now()]);
            $entry = $this->markEntry($entry, $actor);
            $this->drafts->saveReport($product->refresh(), $entry);
            $this->activity->add($actor, 'draft.undone', ['draft_id' => $revisionId, 'product_id' => $productId, 'field' => $field]);
            DB::afterCommit(fn () => StorefrontCatalogCache::invalidate());
        }, 3);
    }

    private function snapshot(Product $product, object $entry, string $field, ?string $path): mixed
    {
        return match ($field) {
            'short_description', 'detailed_description' => $product->getRawOriginal($field),
            'image_alt' => $this->altRow($entry, $path),
            default => $entry->{$field},
        };
    }

    private function altRow(object $entry, ?string $path): ?array
    {
        $this->requireImage($path);
        $row = DB::table('su_seo_image_alt')->where(['entry_id' => $entry->id, 'asset_key' => $this->images->key($path)])->first();

        return $row ? ['alt_text' => $row->alt_text, 'is_decorative' => (int) $row->is_decorative] : null;
    }

    private function write(Product $product, object $entry, string $field, ?string $path, mixed $value, int $actor): void
    {
        switch ($field) {
            case 'short_description':
            case 'detailed_description':
                $product->forceFill([$field => $value])->save();
                return;
            case 'image_alt':
                $this->requireImage($path);
                $identity = ['entry_id' => $entry->id, 'asset_key' => $this->images->key($path)];
                $table = DB::table('su_seo_image_alt');
                if ($value === null) {
                    $table->where($identity)->delete();
                    return;
                }

                $table->upsert([$identity + $value + [
                    'asset_reference' => $path, 'updated_by' => $actor, 'created_at' => now(), 'updated_at' => now(),
                ]], ['entry_id', 'asset_key'], ['alt_text', 'is_decorative', 'updated_by', 'updated_at']);
                return;
            default:
                DB::table('su_seo_entries')->where('id', $entry->id)->update([$field => $value]);
        }
    }

    private function markEntry(object $entry, int $actor): object
    {
        DB::table('su_seo_entries')->where('id', $entry->id)->update([
            'published_by' => $actor, 'published_at' => now(), 'lock_version' => $entry->lock_version + 1, 'updated_at' => now(),
        ]);

        return DB::table('su_seo_entries')->find($entry->id);
    }

    private function safeHtml(string $text): string
    {
        $paragraphs = preg_split('/\R{2,}/u', $text) ?: [$text];
        return implode("\n", array_map(fn ($part) => '<p>'.nl2br(e(trim($part)), false).'</p>', $paragraphs));
    }

    private function requireImage(?string $path): void
    {
        if (!$path) {
            $this->reject('The draft does not identify a product thumbnail.');
        }
    }

    private function requireEnabled(): void
    {
        abort_unless($this->status->enabled(), 403);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['seo' => $message]);
    }

    private function encode(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private function decode(?string $value): array
    {
        return $value ? json_decode($value, true, 512, JSON_THROW_ON_ERROR) : [];
    }
}
