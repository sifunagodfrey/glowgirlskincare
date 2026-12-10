<?php

namespace App\Jobs;

use App\Models\Manage\Products\Product;
use App\Models\User;
use App\Services\AiSeo\AiSeoStatus;
use App\Services\AiSeo\ProductDrafts;
use Illuminate\Support\Facades\DB;
use Throwable;

final class GenerateBulkSeoDraft
{

    public function __construct(public int $itemId) {}

    public function handle(AiSeoStatus $status, ProductDrafts $drafts): void
    {
        $table = DB::table('su_ai_seo_bulk_items')->where('id', $this->itemId);
        if (!(clone $table)->where('status','queued')->update(['status'=>'running','updated_at'=>now()])) {
            return;
        }

        $row = $table->first();
        $actor = User::find($row->actor_id);
        $product = Product::find($row->product_id);
        if (!$status->enabled() || !$actor || $actor->status !== 'active' || !$actor->hasPermission('edit_products')
            || !$actor->hasPermission('view_products') || !$actor->hasPermission('manage_settings') || !$product || !$product->is_active) {
            $this->finish('failed', 'Feature disabled, product unavailable, or permission changed.');
            return;
        }
        try {
            $revision = $drafts->generate($product, $row->field_key, (int) $row->actor_id);
            $this->finish('completed', null, $revision);
        } catch (Throwable $error) {
            $this->finish('failed', 'Draft generation failed. Check provider settings and product details.');
        }
    }

    private function finish(string $status, ?string $message, ?int $revision = null): void
    {
        DB::table('su_ai_seo_bulk_items')->where('id',$this->itemId)->where('status','running')->update([
            'status'=>$status,'message'=>$message,'revision_id'=>$revision,'updated_at'=>now(),
        ]);
    }
}
