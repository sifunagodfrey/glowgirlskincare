<?php

namespace App\Services\AiSeo;

use App\Models\Manage\Products\Product;
use Illuminate\Support\Facades\DB;

final class ProductStorefrontSeo
{
    public function __construct(private AiSeoStatus $status, private ProductImages $images, private Scorecard $scorecard) {}

    public function metadata(Product $product): array
    {
        if (!$this->status->enabled()) {
            return [];
        }

        $entry = DB::table('su_seo_entries')->where(['content_type' => 'product', 'content_id' => $product->id])
            ->whereNotNull('published_at')->first();
        $path = $this->images->path($product->thumbnail);
        $alt = $entry && $path ? DB::table('su_seo_image_alt')->where([
            'entry_id' => $entry->id, 'asset_key' => $this->images->key($path),
        ])->value('alt_text') : null;

        return ['enabled' => true, 'title' => filled($entry?->meta_title) ? ProductMetaTitle::forProduct($entry->meta_title, $product->name) : null, 'description' => $entry?->meta_description,
            'alt' => $alt, 'alt_url' => $alt && $path ? asset($path) : null];
    }

    public function schema(
        Product $product,
        array $metadata,
        ?array $variant,
        float $price,
        int $stock,
        float $rate,
        string $currency,
        string $image
    ): array {
        if (empty($metadata['enabled']) || !is_finite($price * $rate) || $price <= 0 || $rate <= 0
            || !preg_match('/^[A-Z]{3}$/D', $currency) || $image === ''
            || ($product->is_variant && !$variant)) {
            return [];
        }

        $url = route('frontend.products.show', $product->slug);
        $description = $metadata['description'] ?? $this->scorecard->plain($product->short_description ?? '');

        return array_filter([
            '@context' => 'https://schema.org', '@type' => 'Product',
            'name' => $product->name, 'image' => [$image], 'description' => $description,
            'brand' => $product->brand?->name ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
            'sku' => $variant['variant_code'] ?? $product->sku, 'url' => $url,
            'offers' => [
                '@type' => 'Offer', 'url' => $url,
                'price' => number_format($price * $rate, $currency === 'KES' ? 0 : 2, '.', ''),
                'priceCurrency' => $currency,
                'availability' => 'https://schema.org/'.($stock > 0 ? 'InStock' : 'OutOfStock'),
            ],
        ], fn ($value) => $value !== null && $value !== '');
    }
}
