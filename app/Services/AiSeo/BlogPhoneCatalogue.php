<?php

namespace App\Services\AiSeo;

use Illuminate\Support\Facades\DB;

final class BlogPhoneCatalogue
{
    public function select(string $topic, bool $needsIllustration = false): array
    {
        $roundup = (bool) preg_match('/\b(?:best|top|latest|newest|recommend\w*|compare|comparison|phone picks)\b/iu', $topic);
        if ((!$roundup && !$needsIllustration)
            || !preg_match('/\b(?:phones?|smartphones?|moto|razr|handsets?|android)\b/iu', $topic)) {
            return [];
        }

        return DB::table('su_products as product')
            ->join('su_product_categories as category', 'category.id', '=', 'product.category_id')
            ->where('product.is_active', true)
            ->whereNotNull('product.slug')->where('product.slug', '<>', '')
            ->where(fn ($query) => $query->whereRaw('LOWER(category.name) LIKE ?', ['%phone%'])
                ->orWhereRaw('LOWER(category.slug) LIKE ?', ['%phone%']))
            ->orderByDesc('product.created_at')->orderByDesc('product.id')->limit(16)
            ->get(['product.name', 'product.slug', 'product.thumbnail'])
            ->map(function ($product) {
                $image = str_starts_with($product->thumbnail ?? '', 'storage/')
                    ? $product->thumbnail : (new ProductImages)->path($product->thumbnail);
                if (!$image || !preg_match('~^(?:uploads|storage)/[a-z0-9_/.-]+\.(?:avif|webp|jpe?g|png|gif)$~iD', $image) || str_contains($image, '..')) {
                    return null;
                }

                return [
                    'title' => $product->name,
                    'href' => StorefrontUrls::path(route('frontend.products.show', $product->slug, false)),
                    'image' => StorefrontUrls::path('/'.$image),
                ];
            })->filter()->unique('href')->take($roundup ? 4 : 1)->values()->all();
    }
}
