<?php

namespace App\Http\Controllers\Manage\Products;

use App\Http\Controllers\Controller;
use App\Models\Manage\Products\Product;
use App\Services\AiSeo\Activity;
use App\Services\AiSeo\ProductDrafts;
use App\Services\AiSeo\ProductCopyMismatch;
use App\Services\AiSeo\ProductPublishing;
use App\Services\AiSeo\Providers;
use App\Services\AiSeo\Rules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class ProductSeoController extends Controller
{
    public function edit(Request $request, Product $product, ProductDrafts $drafts, Rules $rules)
    {
        $entry = DB::table('su_seo_entries')->where(['content_type' => 'product', 'content_id' => $product->id])->first();
        $revisions = DB::table('su_seo_revisions')->where('entry_id', $entry?->id ?? 0)
            ->whereIn('field_key', array_keys(Providers::FIELDS))->latest('id')->paginate(10)->withQueryString();
        $draftId = $request->integer('draft');
        $draft = $draftId ? $drafts->query()->where('revisions.id', $draftId)
            ->where('entries.content_id', $product->id)->first() : null;
        if ($draftId && !$draft) {
            return redirect()->route('manage.products.seo.edit', ['product' => $product->id])
                ->withErrors(['seo' => 'This draft is no longer available. Check Revision history for its current status.']);
        }
        $payload = $this->decode($draft?->payload);
        $currentReport = $drafts->currentReport($product, $entry);
        $report = $draft ? $this->decode($draft->findings) : $currentReport;
        $values = $drafts->values($product, $entry);
        $fields = Providers::FIELDS;

        $rule = $draft ? DB::table('su_ai_seo_rules')->find($draft->rule_id) : $rules->current('product', $product->category_id);
        $parameters = $this->decode($rule?->criteria)['parameters'] ?? [];
        $targets = [];
        foreach (['meta_title' => 'characters', 'meta_description' => 'characters', 'short_description' => 'words', 'detailed_description' => 'words'] as $field => $unit) {
            $range = $parameters[$field] ?? [];
            if (isset($range['min_'.$unit], $range['max_'.$unit])) {
                $targets[$field] = $range['min_'.$unit].'–'.$range['max_'.$unit].' '.$unit;
            }
        }
        $initialField = (string) $request->string('field', 'meta_title');
        if (!isset($fields[$initialField])) {
            $initialField = 'meta_title';
        }

        return view('manage.products.seo.edit', compact(
            'product', 'entry', 'revisions', 'draft', 'payload', 'report', 'values', 'fields', 'targets', 'initialField', 'currentReport'
        ));
    }

    public function draft(Request $request, Product $product, ProductDrafts $drafts, Activity $activity)
    {
        $data = $request->validate([
            'field' => ['required', Rule::in(array_keys(Providers::FIELDS))],
            'action' => ['required', Rule::in(['generate','manual'])],
            'text' => ['nullable', 'string', 'max:8500', 'required_if:action,manual'],
        ]);
        $actor = $request->user()->getKey();
        if ($data['action'] === 'manual') {
            $id = $drafts->manual($product, $data['field'], $data['text'], $actor);
        } else {
            try {
                $id = $drafts->generate($product, $data['field'], $actor);
            } catch (ProductCopyMismatch $error) {
                return back()->withErrors(['seo' => $error->getMessage()]);
            } catch (\Illuminate\Database\QueryException $error) {
                throw $error;
            } catch (RuntimeException $error) {
                $activity->add($actor, 'draft.generation_failed', ['product_id' => $product->id, 'field' => $data['field']]);
                $message = $data['field'] === 'image_alt'
                    ? 'Check that a supported local thumbnail is available and test the provider credentials. You can enter alt text manually.'
                    : 'Generation failed. Check the active API models and credentials.';
                return back()->withErrors(['seo' => $message]);
            }
        }

        return $this->backToEditor($product, 'Private draft saved and scored.', $id);
    }

    public function review(Request $request, Product $product, int $revision, ProductDrafts $drafts)
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:8500'],
            'review' => ['nullable', 'array'], 'review.*.*' => ['nullable', Rule::in(['passed','failed'])],
        ]);
        $drafts->review($revision, $data['review'] ?? [], $request->user()->getKey(), $data['text'], $product->id);

        return $this->backToEditor($product, 'Draft updated and rescored.', $revision);
    }

    public function publish(Request $request, Product $product, int $revision, ProductPublishing $publishing, ProductDrafts $drafts)
    {
        $hash = $request->validate(['reviewed_hash' => ['required', 'regex:/^[a-f0-9]{64}$/D']])['reviewed_hash'];
        try {
            $applied = $publishing->publish($product->id, $revision, $hash, $request->user()->getKey());
        } catch (ValidationException $error) {
            $parameters = ['product' => $product->id];
            if ($drafts->query()->where('revisions.id', $revision)->where('entries.content_id', $product->id)->exists()) {
                $parameters['draft'] = $revision;
            }

            return redirect()->route('manage.products.seo.edit', $parameters)->withErrors($error->errors());
        }

        return $this->backToEditor($product, $applied ? 'Reviewed field applied.' : 'This draft was already applied.');
    }

    public function undo(Request $request, Product $product, int $revision, ProductPublishing $publishing)
    {
        $publishing->undo($product->id, $revision, $request->user()->getKey());

        return $this->backToEditor($product, 'Previous field value restored.');
    }

    public function refresh(Product $product, ProductDrafts $drafts)
    {
        DB::transaction(function () use ($product, $drafts) {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $drafts->saveReport($product, $drafts->ensureEntry($product->id));
        }, 3);

        return $this->backToEditor($product, 'Current product score updated.');
    }

    public function opportunities()
    {
        $items = DB::table('su_products as products')->leftJoin('su_seo_entries as seo', function ($join) {
            $join->on('seo.content_id', '=', 'products.id')->where('seo.content_type', 'product');
        })->where('products.is_active', true)
            ->where(fn ($query) => $query->whereNull('seo.score')->orWhere('seo.score', '<', 100))
            ->orderByRaw('CASE WHEN seo.score IS NULL THEN 1 ELSE 0 END')
            ->orderBy('seo.score')->orderByDesc('products.views')->orderBy('products.id')
            ->select('products.id', 'products.name', 'products.views', 'seo.score', 'seo.findings', 'seo.scored_at')
            ->paginate(20);

        return view('manage.products.seo.opportunities', compact('items'));
    }

    private function backToEditor(Product $product, string $message, ?int $draft = null)
    {
        $parameters = ['product' => $product->id];
        if ($draft !== null) {
            $parameters['draft'] = $draft;
        }
        return redirect()->route('manage.products.seo.edit', $parameters)->with('success', $message);
    }

    private function decode(?string $value): array
    {
        return $value ? json_decode($value, true, 512, JSON_THROW_ON_ERROR) : [];
    }
}
