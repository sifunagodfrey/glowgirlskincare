<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Core\Banner;
use App\Models\Manage\Products\Category;
use App\Models\Manage\Products\Product;
use App\Services\StorefrontCatalogCache;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const PRODUCTS_PER_RAIL = 12;

    public function index(): View
    {
        $data = StorefrontCatalogCache::remember('glowgirl-home-filled-rails', [], 120, function () {
            $published = Product::query()->where('is_active', true)
                ->with(['category:id,name', 'variants:id,product_id,price,sale_price,stock_quantity']);

            $featuredProduct = (clone $published)->where('slug', 'collagen-night-wrapping-mask')->first();
            $newArrivals = (clone $published)
                ->when($featuredProduct, fn ($query) => $query->whereKeyNot($featuredProduct->id))
                ->latest()->orderByDesc('id')->limit(24)->get();

            $railTitles = [
                'trending-on-social' => 'Trending on Social Media',
                'for-your-skin' => 'For Your Skin',
                'best-sellers' => 'Best Sellers',
                'moisturizers' => 'Moisturizers',
                'for-your-face' => 'For Your Face',
                'masks-exfoliants' => 'Masks & Exfoliants',
                'sun-care' => 'Sun Care',
            ];

            $categories = Category::query()
                ->whereIn('slug', [...array_keys($railTitles), 'trending-on-social-media', 'cleansers', 'serums'])
                ->get(['id', 'slug'])
                ->keyBy('slug');

            if (!$categories->has('trending-on-social') && $categories->has('trending-on-social-media')) {
                $categories->put('trending-on-social', $categories->get('trending-on-social-media'));
            }

            $productRails = collect($railTitles)->map(function (string $title, string $slug) use ($categories, $published) {
                $category = $categories->get($slug);

                return [
                    'title' => $title,
                    'slug' => $slug,
                    'products' => $category
                        ? (clone $published)->inCategories([$category->id])->inRandomOrder()->limit(24)->get()
                        : collect(),
                ];
            });

            $fallbackProducts = $productRails->contains(fn ($rail) => $rail['products']->count() < self::PRODUCTS_PER_RAIL)
                ? (clone $published)->inRandomOrder()->limit(48)->get()
                : collect();

            $banners = Banner::activeOrdered()->where('placement', 'homepage')->limit(6)->get();

            return compact('featuredProduct', 'newArrivals', 'categories', 'banners', 'productRails', 'fallbackProducts');
        });

        $fallbackProducts = $data['fallbackProducts'];
        $data['productRails'] = $data['productRails']->map(function (array $rail) use ($fallbackProducts) {
            $products = $rail['products']->shuffle()->take(self::PRODUCTS_PER_RAIL);
            $rail['fromCategory'] = $products->isNotEmpty();
            $remaining = self::PRODUCTS_PER_RAIL - $products->count();

            if ($remaining > 0) {
                $categoryProductIds = $products->pluck('id')->all();
                $fill = $fallbackProducts
                    ->reject(fn (Product $product) => in_array($product->id, $categoryProductIds, true))
                    ->shuffle()
                    ->take($remaining);
                $products = $products->concat($fill);
            }

            $rail['products'] = $products;

            return $rail;
        });

        return view('frontend.home.index', $data);
    }
}
