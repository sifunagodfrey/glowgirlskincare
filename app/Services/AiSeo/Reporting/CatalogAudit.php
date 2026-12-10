<?php

namespace App\Services\AiSeo\Reporting;

use App\Models\Manage\Products\Product;
use App\Services\AiSeo\AiSeoStatus;
use App\Services\AiSeo\ProductDrafts;
use App\Services\AiSeo\Rules;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class CatalogAudit
{
    public function __construct(
        private Settings $settings, private AiSeoStatus $status, private ProductDrafts $drafts, private Rules $rules
    ) {}

    public function refresh(): int
    {
        if (!$this->status->enabled() || empty($this->settings->get(Settings::TRACKING)['catalog']) || !$this->rules->current('product')) {
            return 0;
        }
        $lock = Cache::lock('ai-seo:scheduled-catalog-audit', 300);
        if (!$lock->get()) {
            return 0;
        }

        try {
            $ids = DB::table('su_products as product')->leftJoin('su_seo_entries as seo', function ($join) {
                $join->on('seo.content_id', '=', 'product.id')->where('seo.content_type', '=', 'product');
            })->where('product.is_active', true)
                ->where(fn ($query) => $query->whereNull('seo.scored_at')->orWhere('seo.scored_at', '<', now()->subDay()))
                ->orderBy('seo.scored_at')->orderBy('product.id')->limit(20)->pluck('product.id');
            $count = 0;
            foreach ($ids as $id) {
                $count += DB::transaction(function () use ($id): int {
                    $product = Product::query()->where('is_active', true)->lockForUpdate()->find($id);
                    if (!$product) {
                        return 0;
                    }
                    $this->drafts->saveReport($product, $this->drafts->ensureEntry($product->id));

                    return 1;
                }, 3);
            }

            return $count;
        } finally {
            $lock->release();
        }
    }
}
