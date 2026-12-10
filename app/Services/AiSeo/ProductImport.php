<?php

namespace App\Services\AiSeo;

use App\Models\Manage\Products\Product;
use App\Services\StorefrontCatalogCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProductImport
{
    public function __construct(private SourcePage $sources, private Providers $providers, private ProductDrafts $drafts,
        private ContentHtml $html, private Activity $activity) {}

    public function prepare(Product $product, array $input, int $actor): int
    {
        $records = [];
        foreach ($input['references'] ?? [] as $i => $reference) {
            if (filled($reference)) {
                $records[] = ['source' => 'Pasted reference '.($i + 1)] + $this->sources->paste($reference);
            }
        }
        if (!empty($input['url'])) {
            $url = $input['url'];
            $records[] = ['source' => $url] + $this->sources->extract($this->sources->fetch($url));
        }
        if (!$records) {
            $this->reject('Paste a reference or enter an approved HTTPS product URL.');
        }

        $names = $specs = [];
        foreach ($records as $row) {
            if ($row['name'] !== '') {
                $names[$row['name']][] = $row['source'];
            }
            foreach ($row['specs'] as $spec) {
                $key = $this->key($spec['name']);
                if ($key === '') {
                    continue;
                }
                $specs[$key]['name'] ??= $spec['name'];
                $specs[$key]['values'][$spec['value']][] = $row['source'];
            }
        }
        $payload = ['names' => $names, 'specs' => array_values(array_slice($specs, 0, 60)),
            'descriptions' => array_map(fn ($row) => ['source' => $row['source'], 'text' => $row['description']], $records),
            'generated' => '', 'basis' => $this->basis($product)];
        $uniqueNames = array_unique(array_map(fn ($name) => $this->key((string) $name), array_keys($names)));
        $payload['generation_note'] = !empty($input['generate']) && count($uniqueNames) > 1
            ? 'The sources list different product names. Confirm the model before writing a description.' : null;
        $generation = !empty($input['generate']) && !$payload['generation_note']
            ? $this->providers->generate('detailed_description', [
                'target' => $product->name,
                'reference_descriptions' => $payload['descriptions'],
                'consistent_source_specs' => array_values(array_filter($payload['specs'], fn ($spec) => count($spec['values']) === 1)),
                'instruction' => 'Write original copy from consistent matching-model facts. Omit all contested values.',
            ]) : null;
        $payload['generated'] = $generation['text'] ?? '';

        return DB::transaction(function () use ($product, $payload, $generation, $actor) {
            $entry = $this->drafts->ensureEntry($product->id);
            $id = DB::table('su_seo_revisions')->insertGetId([
                'entry_id' => $entry->id, 'field_key' => 'product_import', 'status' => 'draft',
                'provider' => $generation['provider'] ?? null, 'model' => $generation['model'] ?? null,
                'payload' => json_encode($payload, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
                'base_lock_version' => $entry->lock_version, 'created_by' => $actor,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->activity->add($actor, 'import.prepared', ['product_id' => $product->id, 'revision_id' => $id]);
            return $id;
        }, 3);
    }

    public function draft(int $productId, int $revision, bool $lock = false): object
    {
        $row = DB::table('su_seo_revisions as r')->join('su_seo_entries as e', 'e.id', '=', 'r.entry_id')
            ->where(['e.content_type' => 'product', 'e.content_id' => $productId, 'r.field_key' => 'product_import', 'r.id' => $revision])
            ->select('r.*')->when($lock, fn ($query) => $query->lockForUpdate())->first();
        abort_unless($row, 404);

        return $row;
    }

    public function apply(int $productId, int $revision, array $input, int $actor): void
    {
        DB::transaction(function () use ($productId, $revision, $input, $actor) {
            $product = Product::query()->lockForUpdate()->findOrFail($productId);
            $entry = $this->drafts->ensureEntry($productId);
            $row = $this->draft($productId, $revision, true);
            $payload = json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR);
            if ($row->status !== 'draft' || !hash_equals($payload['basis'], $this->basis($product))) {
                $this->reject('The product or import changed. Prepare a new review.');
            }

            $old = $new = [];
            if (!empty($input['name'])) {
                if (!array_key_exists($input['name'], $payload['names'])) {
                    $this->reject('Choose a name from the reviewed sources.');
                }
                $new['name'] = $input['name'];
            }
            if (filled($input['description'] ?? null)) {
                $new['detailed_description'] = $this->html->paragraphs($input['description']);
            }

            $specs = $product->specifications ?? [];
            foreach ($input['specs'] ?? [] as $index => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $spec = $payload['specs'][$index] ?? null;
                if (!$spec || !array_key_exists($value, $spec['values'])) {
                    $this->reject('One of the selected specification values is unavailable.');
                }

                $key = $this->key($spec['name']);
                $existing = array_keys(array_filter($specs, fn ($row) => $this->key((string) ($row['name'] ?? '')) === $key));
                if ($existing) {
                    // The import never replaces a saved specification with a conflicting value.
                    continue;
                }
                $specs[] = ['name' => $spec['name'], 'value' => $value];
            }
            if ($specs !== ($product->specifications ?? [])) {
                $new['specifications'] = $specs;
            }
            if (!$new) {
                $this->reject('Select at least one new field or specification.');
            }

            foreach (array_keys($new) as $key) {
                $old[$key] = $product->{$key};
            }
            $product->forceFill($new)->save();
            DB::table('su_seo_revisions')->where('id', $revision)->update([
                'status' => 'published', 'published_at' => now(), 'published_by' => $actor, 'updated_at' => now(),
                'previous_values' => json_encode($old, JSON_THROW_ON_ERROR),
                'payload' => json_encode($payload + ['applied' => $new], JSON_THROW_ON_ERROR),
            ]);
            DB::table('su_seo_entries')->where('id', $entry->id)->update([
                'score' => null, 'scored_at' => null, 'lock_version' => $entry->lock_version + 1, 'updated_at' => now(),
            ]);
            $this->activity->add($actor, 'import.applied', ['product_id' => $productId, 'revision_id' => $revision]);
            DB::afterCommit(fn () => StorefrontCatalogCache::invalidate());
        }, 3);
    }

    public function undo(int $productId, int $revision, int $actor): void
    {
        DB::transaction(function () use ($productId, $revision, $actor) {
            $product = Product::query()->lockForUpdate()->findOrFail($productId);
            $entry = $this->drafts->ensureEntry($productId);
            $row = $this->draft($productId, $revision, true);
            $payload = json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR);
            $old = json_decode($row->previous_values ?? '{}', true, 512, JSON_THROW_ON_ERROR);
            if ($row->status !== 'published' || empty($payload['applied']) || !$old) {
                $this->reject('Only an applied import can be restored.');
            }

            foreach ($payload['applied'] as $field => $value) {
                if ($product->{$field} !== $value) {
                    $this->reject('The product was edited after the import. Review the changes before restoring it.');
                }
            }

            $product->forceFill($old)->save();
            DB::table('su_seo_revisions')->where('id', $revision)->update(['status'=>'undone','updated_at'=>now()]);
            DB::table('su_seo_entries')->where('id', $entry->id)->update([
                'score' => null, 'scored_at' => null, 'lock_version' => $entry->lock_version + 1, 'updated_at' => now(),
            ]);
            $this->activity->add($actor, 'import.undone', ['product_id' => $productId, 'revision_id' => $revision]);
            DB::afterCommit(fn () => StorefrontCatalogCache::invalidate());
        }, 3);
    }

    public function key(string $name): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($name)) ?? '');
    }

    private function basis(Product $product): string
    {
        return hash('sha256', json_encode(
            [$product->name, $product->detailed_description, $product->specifications],
            JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE
        ));
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['import' => $message]);
    }
}
