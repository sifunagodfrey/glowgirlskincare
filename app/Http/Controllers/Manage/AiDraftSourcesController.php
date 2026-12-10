<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Services\AiSeo\BlogCriteriaMismatch;
use App\Services\AiSeo\BlogEditorSeo;
use App\Services\AiSeo\DraftSources;
use App\Services\AiSeo\NewProductDraft;
use App\Services\AiSeo\ProductCopyMismatch;
use App\Services\AiSeo\ProviderDraftFailed;
use App\Models\Manage\Products\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class AiDraftSourcesController extends Controller
{
    public function __invoke(Request $request, string $kind, DraftSources $sources, NewProductDraft $products, BlogEditorSeo $blogs)
    {
        return $this->generate($request, $kind, $sources, $products, $blogs);
    }

    public function editProduct(Request $request, Product $product, DraftSources $sources, NewProductDraft $products, BlogEditorSeo $blogs)
    {
        return $this->generate($request, 'product-edit', $sources, $products, $blogs, $product);
    }

    private function generate(Request $request, string $kind, DraftSources $sources, NewProductDraft $products, BlogEditorSeo $blogs, ?Product $product = null)
    {
        $data = $request->validate([
            'sources' => ['nullable', 'array', 'list', 'max:4'],
            'sources.*' => ['nullable', 'string', 'max:12000'],
            'brief' => ['nullable', 'string', 'max:4000'],
            'title' => ['nullable', 'string', 'max:255'],
            'post_id' => ['nullable', 'integer'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string', 'max:100000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'has_new_cover' => ['nullable', 'boolean'],
            'category_id' => ['nullable', 'integer'],
            'field' => [$product ? 'required' : 'nullable', 'in:specifications,short_description,detailed_description'],
        ]);
        $seconds = (int) ini_get('max_execution_time');
        if ($seconds > 0 && $seconds < 80 && function_exists('set_time_limit')) {
            set_time_limit(80);
        }
        $references = $sources->read($data['sources'] ?? []);
        $brief = trim($data['brief'] ?? '');
        if (!$product && !$references['sources'] && $brief === '') {
            return response()->json(['message' => 'Add at least one readable source or enter a brief.', 'warnings' => $references['warnings']], 422);
        }

        try {
            $draft = match ($kind) {
                'product' => $products->generate($references['sources'], $brief, isset($data['category_id']) ? (int) $data['category_id'] : null),
                'product-edit' => $products->regenerate($product, $data['field'], $references['sources'], $brief),
                default => $blogs->generatePackage([
                    'brief' => $brief, 'title' => $data['title'] ?? '',
                    'source_references' => array_values($references['sources']),
                ] + array_intersect_key($data, array_flip(['post_id', 'excerpt', 'content', 'meta_title', 'meta_description', 'has_new_cover']))),
            };
        } catch (ValidationException $error) {
            return response()->json(['message' => collect($error->errors())->flatten()->first(), 'warnings' => $references['warnings']], 422);
        } catch (BlogCriteriaMismatch|ProductCopyMismatch $error) {
            return response()->json(['message' => $error->getMessage(), 'warnings' => $references['warnings']], 422);
        } catch (ProviderDraftFailed $error) {
            return response()->json(['message' => $error->getMessage(), 'warnings' => $references['warnings']], 502);
        } catch (QueryException $error) {
            throw $error;
        } catch (RuntimeException) {
            return response()->json(['message' => 'AI could not generate a usable draft from the readable sources. Check provider access or add more source details.', 'warnings' => $references['warnings']], 502);
        }

        return response()->json(['draft' => $draft, 'warnings' => array_merge($references['warnings'], $draft['warnings'] ?? [])]);
    }
}
