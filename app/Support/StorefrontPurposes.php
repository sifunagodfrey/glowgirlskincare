<?php

namespace App\Support;

use App\Models\Manage\Products\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class StorefrontPurposes
{
    public static function selected(Request $request): array
    {
        return array_values(array_unique(array_filter(
            array_slice((array) $request->query('purpose', []), 0, 10),
            fn ($slug) => is_string($slug) && preg_match('/^[a-z0-9-]{1,100}$/D', $slug)
        )));
    }

    public static function apply(Builder $products, array $selected): void
    {
        if ($selected === [] || ! self::available()) {
            return;
        }

        $products->whereExists(fn ($link) => $link->selectRaw('1')
            ->from('su_product_purpose as link')
            ->join('su_product_purposes as purpose', 'purpose.id', '=', 'link.purpose_id')
            ->whereColumn('link.product_id', 'su_products.id')
            ->whereIn('purpose.slug', $selected));
    }

    public static function options(?Builder $products = null, array $selected = []): Collection
    {
        if (! self::available()) {
            return collect();
        }

        $ids = (clone ($products ?? Product::where('is_active', true)))
            ->reorder()->select('su_products.id');

        return DB::table('su_product_purposes as purpose')
            ->where(fn ($facets) => $facets->whereIn('purpose.slug', $selected)->orWhereExists(
                fn ($link) => $link->selectRaw('1')->from('su_product_purpose as link')
                    ->whereColumn('link.purpose_id', 'purpose.id')
                    ->whereIn('link.product_id', $ids)
            ))
            ->orderBy('purpose.position')->orderBy('purpose.name')
            ->get(['purpose.name', 'purpose.slug']);
    }

    private static function available(): bool
    {
        return once(fn () => Schema::hasTable('su_product_purposes') && Schema::hasTable('su_product_purpose'));
    }
}
