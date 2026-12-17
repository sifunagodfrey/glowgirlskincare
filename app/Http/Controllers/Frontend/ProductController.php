<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Client\Wishlist;
use App\Models\Frontend\Cart;
use App\Models\Manage\Products\Brand;
use App\Models\Manage\Products\Category;
use App\Models\Manage\Products\Label;
use App\Models\Manage\Products\Product;
use App\Support\ColorSwatch;
use App\Support\StorefrontPurposes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductController extends Controller
{
    /** Only products with a valid reduced price, including variant-level offers. */
    public function limitedOffers()
    {
        $data = \App\Services\StorefrontCatalogCache::remember(
            'glowgirl-offers', request()->query(), 60,
            fn () => $this->limitedOffersUncached()->getData()
        );
        return view('frontend.offers.index', $data);
    }

    private function limitedOffersUncached()
    {
        $discounted = fn () => Product::query()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->where(function ($simple) {
                    $simple->where('is_variant', false)
                        ->whereNotNull('sale_price')
                        ->where('sale_price', '>', 0)
                        ->whereColumn('sale_price', '<', 'price');
                })->orWhere(function ($variant) {
                    $variant->where('is_variant', true)
                        ->whereHas('variants', fn ($v) => $v
                            ->whereNotNull('sale_price')
                            ->where('sale_price', '>', 0)
                            ->whereColumn('sale_price', '<', 'price'));
                });
            });

        $selectedCategory = request()->integer('category_id');
        $priceRange = request('price_range', '');
        $selectedFilters = request('filters', []);
        $selectedFilters = is_array($selectedFilters) ? $selectedFilters : [];

        $effectivePrice = "CASE WHEN su_products.is_variant = 1 THEN
            (SELECT MIN(CASE WHEN v.sale_price > 0 AND v.sale_price < v.price THEN v.sale_price ELSE v.price END)
             FROM su_product_variants v WHERE v.product_id = su_products.id)
            ELSE CASE WHEN su_products.sale_price > 0 AND su_products.sale_price < su_products.price
                THEN su_products.sale_price ELSE su_products.price END END";

        $ranges = [
            '0-5000' => [0, 5000],
            '5000-20000' => [5000, 20000],
            '20000-50000' => [20000, 50000],
            '50000-100000' => [50000, 100000],
            '100000+' => [100000, null],
        ];

        $query = $discounted()->with(['category', 'brand', 'variants:id,product_id,price,sale_price,stock_quantity']);
        if ($selectedCategory) {
            $query->inCategories([$selectedCategory]);
        }
        if (array_key_exists($priceRange, $ranges)) {
            [$min, $max] = $ranges[$priceRange];
            $query->whereRaw("($effectivePrice) >= ?", [$min]);
            if ($max !== null) $query->whereRaw("($effectivePrice) <= ?", [$max]);
        }

        // Offer-only categories and variant facets. Options without discounted products are hidden.
        $categories = Category::where('slug', '!=', 'uncategorized')->withCount(['catalogProducts as products_count' => fn ($q) => $q
            ->where('is_active', true)
            ->where(function ($discount) {
                $discount->where(function ($simple) {
                    $simple->where('is_variant', false)->where('sale_price', '>', 0)
                        ->whereColumn('sale_price', '<', 'price');
                })->orWhere(function ($variant) {
                    $variant->where('is_variant', true)->whereHas('variants', fn ($v) => $v
                        ->where('sale_price', '>', 0)->whereColumn('sale_price', '<', 'price'));
                });
            })])->having('products_count', '>', 0)->orderBy('name')->get();

        $availableFilters = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('su_filter_groups')
            && \Illuminate\Support\Facades\Schema::hasTable('su_filter_options')) {
            $facetProductIds = $discounted()->when($selectedCategory,
                fn ($q) => $q->inCategories([$selectedCategory]))->select('su_products.id');
            $usedValues = DB::table('su_product_variant_attributes as va')
                ->join('su_product_variants as v', 'v.id', '=', 'va.variant_id')
                ->join('su_product_attribute_values as av', 'av.id', '=', 'va.attribute_value_id')
                ->join('su_product_attributes as a', 'a.id', '=', 'av.attribute_id')
                ->whereIn('v.product_id', $facetProductIds)
                ->select('a.name', 'av.value')
                ->selectRaw('COUNT(DISTINCT v.product_id) as product_count')
                ->groupBy('a.name', 'av.value')->get();
            $groups = DB::table('su_filter_groups')->where('name', '!=', 'Price')
                ->orderBy('sort_order')->orderBy('name')->get();
            $options = DB::table('su_filter_options')->get()->groupBy('filter_group_id');
            foreach ($groups as $group) {
                $valid = $options->get($group->id, collect())->map(function ($option) use ($group, $usedValues) {
                    $match = $usedValues->first(fn ($u) => $u->name === $group->name && $u->value === $option->value);
                    return ['value' => $option->value, 'count' => $match ? (int)$match->product_count : 0];
                })->filter(fn ($option) => $option['count'] > 0)->values();
                if ($valid->isNotEmpty()) {
                    $availableFilters->push(['id' => $group->id, 'name' => $group->name, 'options' => $valid]);
                    $chosen = array_values(array_intersect((array)($selectedFilters[$group->id] ?? []), $valid->pluck('value')->all()));
                    if ($chosen) {
                        $query->whereHas('variants.variantAttributes', function ($v) use ($group, $chosen) {
                            $v->whereHas('attribute', fn ($a) => $a->where('name', $group->name))
                                ->whereHas('attributeValue', fn ($a) => $a->whereIn('value', $chosen));
                        });
                    }
                }
            }
        }

        switch (request('sort', 'newest')) {
            case 'price_asc': $query->orderByRaw("($effectivePrice) ASC"); break;
            case 'price_desc': $query->orderByRaw("($effectivePrice) DESC"); break;
            case 'name_asc': $query->orderBy('name'); break;
            default: $query->latest(); break;
        }
        $products = $query->paginate(12)->withQueryString();

        // Existing shared deadline stays unchanged.
        $endsAt = \Illuminate\Support\Facades\Cache::rememberForever(
            'glowgirl_limited_offers_ends_at',
            fn () => \Carbon\Carbon::now('Africa/Nairobi')
                ->startOfDay()->addDays(3)->toIso8601String()
        );

        return view('frontend.offers.index', compact(
            'products', 'endsAt', 'categories', 'availableFilters',
            'selectedFilters', 'selectedCategory', 'priceRange'
        ));
    }

    // ---------------
    // Products Listing (unchanged)
    // ---------------
    public function index()
    {
        // Guard against crawler-generated filter combinations (e.g. 16 colours ticked at once).
        // Every unique query string misses the cache and runs ~12 facet queries, which can
        // overload the database and cause 5xx errors. Real shoppers never need more than this.
        $attrCount = 0;
        $attrGroups = 0;
        foreach ((array) request('attr', []) as $vals) {
            $attrGroups++;
            $attrCount += is_array($vals) ? count($vals) : 1;
        }
        abort_if($attrGroups > 4 || $attrCount > 6, 404);

        $data = \App\Services\StorefrontCatalogCache::remember(
            'glowgirl-products', request()->query(), 90,
            fn () => $this->indexUncached()->getData()
        );
        // Always fetch the current visitor's wishlist outside of shared catalog caching.
        $data['wishlistIds'] = Auth::check()
            ? Wishlist::where('user_id', Auth::id())->pluck('product_id')->toArray()
            : [];
        return view('frontend.products.index', $data);
    }

    private function indexUncached()
    {
        $query = Product::with([
                'category', 'brand', 'label',
                'variants:id,product_id,price,sale_price,stock_quantity',
            ])
            ->where('is_active', true);

        if (request('search')) {
            $search = request('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if (request('category_id')) {
            $query->inCategories([request()->integer('category_id')]);
        }
        if (request('brand_id')) {
            $query->where('brand_id', request('brand_id'));
        }
        if (request('label_id')) {
            $query->where('label_id', request('label_id'));
        }

        $minPrice   = request('min_price');
        $maxPrice   = request('max_price');
        $priceRange = request('price_range');
        $condition  = request('condition');

        $customPriceAbsent = ($minPrice === null || $minPrice === '') && ($maxPrice === null || $maxPrice === '');
        if ($priceRange && $customPriceAbsent) {
            [$minPrice, $maxPrice] = match ($priceRange) {
                '0-5000'       => [0, 5000],
                '5000-20000'   => [5000, 20000],
                '20000-50000'  => [20000, 50000],
                '50000-100000' => [50000, 100000],
                '100000+'      => [100000, null],
                default        => [null, null],
            };
        }

        $effectivePriceSql = "CASE
            WHEN su_products.is_variant = 1
                THEN COALESCE((SELECT MIN(COALESCE(pv.sale_price, pv.price)) FROM su_product_variants pv WHERE pv.product_id = su_products.id), 0)
            ELSE COALESCE(su_products.sale_price, su_products.price, 0)
        END";

        if ($minPrice !== null && $minPrice !== '') {
            $query->whereRaw("({$effectivePriceSql}) >= ?", [$minPrice]);
        }
        if ($maxPrice !== null && $maxPrice !== '') {
            $query->whereRaw("({$effectivePriceSql}) <= ?", [$maxPrice]);
        }
        if ($condition && $condition !== 'all') {
            $query->where('condition', $condition);
        }

        // Attribute filters (?attr[color][]=black&attr[storage][]=256gb): OR inside
        // one attribute, AND between attributes.
        $selectedAttrs = $this->selectedAttributes();
        $this->applyAttributeFilters($query, $selectedAttrs);
        $selectedPurposes = StorefrontPurposes::selected(request());
        $purposeOptions = StorefrontPurposes::options($query, $selectedPurposes);
        StorefrontPurposes::apply($query, $selectedPurposes);

        match (request('sort', 'latest')) {
            'price_asc'    => $query->orderByRaw('COALESCE(sale_price, price) ASC'),
            'price_desc'   => $query->orderByRaw('COALESCE(sale_price, price) DESC'),
            'name_asc'     => $query->orderBy('name'),
            'top_rated'    => $query->orderByRaw('(SELECT IFNULL(AVG(rating), 0) FROM su_product_reviews WHERE product_id = su_products.id AND status = "approved") DESC'),
            'most_reviews' => $query->orderByRaw('(SELECT COUNT(*) FROM su_product_reviews WHERE product_id = su_products.id AND status = "approved") DESC'),
            default        => $query->latest(),
        };

        $products = $query->paginate(16)->withQueryString(); // 4 rows of 4

        $searchTerm = request('search');

        $baseCountQuery = fn ($q) => $q
            ->where('is_active', true)
            ->when($searchTerm, fn ($q) => $q->where(
                fn ($s) => $s->where('name', 'like', "%{$searchTerm}%")
                             ->orWhere('sku',  'like', "%{$searchTerm}%")
            ))
            ->when($minPrice !== null && $minPrice !== '', fn ($q) => $q->whereRaw("({$effectivePriceSql}) >= ?", [$minPrice]))
            ->when($maxPrice !== null && $maxPrice !== '', fn ($q) => $q->whereRaw("({$effectivePriceSql}) <= ?", [$maxPrice]))
            ->when($condition && $condition !== 'all', fn ($q) => $q->where('condition', $condition));

        $categories = Category::where('slug', '!=', 'uncategorized')->withCount([
            'catalogProducts as products_count' => fn ($q) => $baseCountQuery($q)
                ->when(request('brand_id'), fn ($q) => $q->where('brand_id', request('brand_id')))
                ->when(request('label_id'), fn ($q) => $q->where('label_id', request('label_id'))),
        ])->orderBy('name')->get();

        $brands = Brand::withCount([
            'products' => fn ($q) => $baseCountQuery($q)
                ->when(request('category_id'), fn ($q) => $q->inCategories([request()->integer('category_id')]))
                ->when(request('label_id'),    fn ($q) => $q->where('label_id',    request('label_id'))),
        ])->orderBy('name')->get();

        $labels = Label::withCount([
            'products' => fn ($q) => $baseCountQuery($q)
                ->when(request('category_id'), fn ($q) => $q->inCategories([request()->integer('category_id')]))
                ->when(request('brand_id'),    fn ($q) => $q->where('brand_id',    request('brand_id'))),
        ])->orderBy('name')->get();

        // ---------------
        // Attribute facets. Built only from the products that match the current
        // search / category / brand / label / price, so a filter such as Memory
        // appears only when products in this result set actually have it.
        // Counts for one attribute ignore that attribute's own selection so the
        // other options stay visible and switchable.
        // ---------------
        $contextQuery = fn () => Product::query()
            ->select('su_products.id')
            ->where('is_active', true)
            ->when($searchTerm, fn ($q) => $q->where(
                fn ($s) => $s->where('name', 'like', "%{$searchTerm}%")
                             ->orWhere('sku',  'like', "%{$searchTerm}%")
            ))
            ->when(request('category_id'), fn ($q) => $q->inCategories([request()->integer('category_id')]))
            ->when(request('brand_id'),    fn ($q) => $q->where('brand_id',    request('brand_id')))
            ->when(request('label_id'),    fn ($q) => $q->where('label_id',    request('label_id')))
            ->when($minPrice !== null && $minPrice !== '', fn ($q) => $q->whereRaw("({$effectivePriceSql}) >= ?", [$minPrice]))
            ->when($maxPrice !== null && $maxPrice !== '', fn ($q) => $q->whereRaw("({$effectivePriceSql}) <= ?", [$maxPrice]))
            ->when($condition && $condition !== 'all', fn ($q) => $q->where('condition', $condition));

        $attributeGroups = DB::table('su_product_attributes as pa')
            ->whereIn('pa.product_id', $contextQuery())
            ->select('pa.slug', DB::raw('MIN(pa.name) as name'))
            ->groupBy('pa.slug')
            ->orderBy('name')
            ->limit(12)
            ->get();

        $attributeFilters = [];
        foreach ($attributeGroups as $group) {
            $scoped = $contextQuery();
            $this->applyAttributeFilters($scoped, $selectedAttrs, $group->slug);

            $values = DB::table('su_product_attributes as pa')
                ->join('su_product_attribute_values as pav', 'pav.attribute_id', '=', 'pa.id')
                ->whereIn('pa.product_id', $scoped)
                ->where('pa.slug', $group->slug)
                ->select('pav.slug', DB::raw('MIN(pav.value) as value'), DB::raw('COUNT(DISTINCT pa.product_id) as products_count'))
                ->groupBy('pav.slug')
                ->get()
                ->sortBy('value', SORT_NATURAL | SORT_FLAG_CASE)
                ->values();

            $isActive = ! empty($selectedAttrs[$group->slug]);

            // Hide filters that cannot narrow anything (fewer than two options)
            // unless the shopper has already picked one of them.
            if ($values->count() < 2 && ! $isActive) {
                continue;
            }

            $attributeFilters[] = [
                'slug'   => $group->slug,
                'name'   => $group->name,
                'values' => $values,
            ];
        }

        $wishlistIds = []; // Per-user wishlist is added after the public data cache.

        $countyList = DB::table('su_counties')->orderBy('name')->get(['id', 'name']);

        $filters = [
            'min_price'   => request('min_price', ''),
            'max_price'   => request('max_price', ''),
            'price_range' => request('price_range', ''),
            'condition'   => $condition ?? '',
        ];

        return view('frontend.products.index', compact('products', 'categories', 'brands', 'labels', 'wishlistIds', 'countyList', 'filters', 'attributeFilters', 'selectedAttrs', 'purposeOptions', 'selectedPurposes'));
    }

    // ---------------
    // Read ?attr[slug][]=value from the request as [slug => [value, ...]]
    // ---------------
    private function selectedAttributes(): array
    {
        $raw = request('attr', []);
        if (! is_array($raw)) {
            return [];
        }

        $selected = [];
        foreach ($raw as $attrSlug => $valueSlugs) {
            $valueSlugs = array_values(array_filter(
                array_map('strval', (array) $valueSlugs),
                fn ($v) => $v !== ''
            ));
            if ($valueSlugs !== [] && is_string($attrSlug)) {
                $selected[$attrSlug] = $valueSlugs;
            }
        }

        return $selected;
    }

    // ---------------
    // Restrict a su_products query to products carrying the chosen attribute
    // values. $except skips one attribute (used when counting its own options).
    // ---------------
    private function applyAttributeFilters($query, array $selected, ?string $except = null): void
    {
        foreach ($selected as $attrSlug => $valueSlugs) {
            if ($attrSlug === $except) {
                continue;
            }

            $query->whereExists(function ($sub) use ($attrSlug, $valueSlugs) {
                $sub->select(DB::raw(1))
                    ->from('su_product_attributes as pa')
                    ->join('su_product_attribute_values as pav', 'pav.attribute_id', '=', 'pa.id')
                    ->whereColumn('pa.product_id', 'su_products.id')
                    ->where('pa.slug', $attrSlug)
                    ->whereIn('pav.slug', $valueSlugs);
            });
        }
    }

    // ---------------
    // Single Product
    // ---------------
    public function show(string $slug)
    {
        $product = Product::with([
            'category', 'brand', 'label',
            'categories', 'labels',
            'variants.variantAttributes.attributeValue', 'reviews.user',
            'media', 'flashSale',
        ])->where('slug', $slug)
          ->where('is_active', true)
          ->firstOrFail();

        // Count at most one view per product, visitor and 30-minute window.
        // This reduces artificial inflation from repeated refreshes.
        $visitorKey = hash('sha256', (string) request()->ip() . '|' . (string) request()->userAgent());
        $viewKey = 'product_view:' . $product->id . ':' . $visitorKey;
        if (Cache::add($viewKey, true, now()->addMinutes(30))) {
            Product::whereKey($product->id)->increment('views');
        }

        $attrGroups = [];
        foreach ($product->attributes()->with('values')->get() as $attr) {
            $attrGroups[$attr->id] = [
                'id'     => $attr->id,
                'name'   => $attr->name,
                'values' => $attr->values->pluck('value')->toArray(),
            ];
        }

        $colorGroup = collect($attrGroups)->first(fn ($group) => ColorSwatch::isColorGroup($group['name']));
        $configuredColorSwatches = $product->is_variant && $colorGroup
            && Schema::hasTable('su_filter_groups') && Schema::hasTable('su_filter_options')
            ? ColorSwatch::configuredFor($colorGroup['name'])
            : collect();

        $normalizeImagePath = fn (string $path): string =>
            str_starts_with($path, 'uploads/')
                ? $path
                : 'uploads/products/images/' . $path;

        $allImages = [];
        if ($product->thumbnail) {
            $allImages[] = asset($normalizeImagePath($product->thumbnail));
        }
        foreach ($product->media->where('type', 'image')->whereNotNull('file_path') as $media) {
            $allImages[] = asset($normalizeImagePath($media->file_path));
        }
        if (empty($allImages)) {
            $allImages[] = asset('public/images/placeholder.png');
        }

        $approvedReviews = $product->reviews->where('status', 'approved');
        $avgRating       = $approvedReviews->avg('rating') ?? 0;
        $reviewCount     = $approvedReviews->count();

        $basePrice    = (float) ($product->sale_price && $product->sale_price < $product->price ? $product->sale_price : $product->price);
        $baseOriginal = (float) $product->price;
        $hasDiscount  = $product->sale_price && $product->sale_price < $product->price;

        $hasVariants = $product->is_variant && $product->variants->isNotEmpty();
        $untracked = $hasVariants
            ? $product->variants->contains(fn ($v) => $v->stock_quantity === null)
            : $product->stock_quantity === null;
        $baseStock = $untracked
            ? \App\Models\Core\Product::UNTRACKED_STOCK
            : (int) ($hasVariants ? $product->variants->sum('stock_quantity') : $product->stock_quantity);

        $variantsJson = $product->variants->map(fn ($variant) => [
            'id'             => $variant->id,
            'variant_code'   => $variant->variant_code,
            'price'          => (float) $variant->price,
            'sale_price'     => $variant->sale_price ? (float) $variant->sale_price : null,
            'stock_quantity' => (int) ($variant->stock_quantity ?? \App\Models\Core\Product::UNTRACKED_STOCK),
            'image'          => $variant->storefront_image_url,
            'attrs'          => $variant->variantAttributes->map(fn ($va) => [
                'attribute_id' => $va->attribute_id,
                'value'        => optional($va->attributeValue)->value ?? '',
            ])->values(),
        ])->values();

        $variantMinPrice = null;
        $variantMaxPrice = null;
        if ($product->is_variant && $product->variants->isNotEmpty()) {
            $effectivePrices = $product->variants->map(
                fn ($v) => ($v->sale_price && $v->sale_price < $v->price)
                    ? (float) $v->sale_price
                    : (float) $v->price
            )->filter(fn ($price) => $price > 0);
            $variantMinPrice = $effectivePrices->min();
            $variantMaxPrice = $effectivePrices->max();
            // If only one distinct price, do not treat as range
            if ($variantMinPrice == $variantMaxPrice) {
                $variantMaxPrice = null;
            }
        }

        $bulkMinPrice  = null;
        $bulkTiersJson = collect();

        $isFlashSale = $product->flashSale
            && $product->flashSale->status === 'active'
            && now()->between($product->flashSale->start_time, $product->flashSale->end_time);
        $flashDiscount = $isFlashSale ? $product->flashSale->discount_percentage : 0;
        $flashEndsAt   = $isFlashSale ? $product->flashSale->end_time->timestamp * 1000 : 0;
        $saleDiscount = $hasDiscount
            ? round((($product->price - $product->sale_price) / $product->price) * 100)
            : 0;

        $sellerName = null;
        $relatedSectionTitle = 'Related Products';
        $recommendationQuery = Product::query()
            ->with(['brand', 'label', 'variants', 'category:id,name'])
            ->where('su_products.is_active', true)->whereKeyNot($product->id);

        $relationships = Schema::hasTable('su_product_relationships')
            ? DB::table('su_product_relationships')->where('product_id', $product->id)
                ->orderBy('position')->orderBy('related_product_id')->get()
            : collect();
        $recommendations = function (string $type, array $exclude = []) use ($relationships, $recommendationQuery) {
            $ids = $relationships->where('relationship_type', $type)->pluck('related_product_id')->values();
            $products = (clone $recommendationQuery)->whereKey($ids->all())
                ->whereNotIn('su_products.id', $exclude)->get()->keyBy('id');

            return $ids->map(fn ($id) => $products->get($id))->filter()->take(4)->values();
        };

        $complementaryProducts = $recommendations('complementary');
        $excluded = $complementaryProducts->pluck('id')->all();
        $relatedProducts = $recommendations('related', $excluded);
        $categoryIds = $product->categories->modelKeys();
        $categoryIds[] = $product->category_id;

        if ($relatedProducts->count() < 4 && array_filter($categoryIds)) {
            $relatedProducts = $relatedProducts->concat((clone $recommendationQuery)
                ->inCategories($categoryIds)
                ->whereNotIn('su_products.id', [...$excluded, ...$relatedProducts->pluck('id')->all()])
                ->latest()->orderByDesc('su_products.id')->limit(4 - $relatedProducts->count())->get());
        }

        $relatedProductsWithMeta = $relatedProducts->map(function (Product $related) {
            $related->price_meta = $this->computePriceMetadata($related);

            return $related;
        });
        $productVideos = $product->media->where('type', 'video')->sortBy('position')->map(function ($media) {
            if ($media->source === 'youtube') {
                $videoId = (string) $media->youtube_video_id;

                return preg_match('/^[A-Za-z0-9_-]{11}$/D', $videoId)
                    ? ['youtube' => true, 'url' => 'https://www.youtube-nocookie.com/embed/' . $videoId, 'caption' => $media->caption]
                    : null;
            }

            $path = (string) $media->file_path;
            if (! preg_match('~^(?:public/)?(?:uploads|storage)/[A-Za-z0-9_/-]+\.(?:mp4|webm)$~iD', $path)) {
                return null;
            }

            return ['youtube' => false, 'url' => asset($path), 'caption' => $media->caption];
        })->filter()->values();

        $wishlistVariantIds = Auth::check()
            ? Wishlist::where('user_id', Auth::id())->where('product_id', $product->id)
                ->pluck('variant_id')->map(fn ($id) => $id === null ? null : (int) $id)->all()
            : [];

        $cartItems = [];
        if (Auth::check()) {
            $cart = Cart::where('user_id', Auth::id())->with('items')->first();
            if ($cart) {
                foreach ($cart->items as $item) {
                    $cartItems[] = [
                        'product_id' => $item->product_id,
                        'variant_id' => $item->variant_id,
                    ];
                }
            }
        } else {
            $sessionCart = session('cart', []);
            foreach ($sessionCart as $item) {
                $cartItems[] = [
                    'product_id' => $item['product_id'],
                    'variant_id' => $item['variant_id'] ?? null,
                ];
            }
        }

        return view('frontend.products.show', compact(
            'product',
            'attrGroups',
            'configuredColorSwatches',
            'allImages',
            'approvedReviews',
            'avgRating',
            'reviewCount',
            'basePrice',
            'baseOriginal',
            'baseStock',
            'hasDiscount',
            'variantsJson',
            'variantMinPrice',
            'variantMaxPrice',
            'bulkMinPrice',
            'bulkTiersJson',
            'isFlashSale',
            'flashDiscount',
            'flashEndsAt',
            'saleDiscount',
            'relatedProducts',
            'relatedProductsWithMeta',
            'complementaryProducts',
            'productVideos',
            'sellerName',
            'relatedSectionTitle',
            'wishlistVariantIds',
            'cartItems'
        ));
    }

    /**
     * Compute price metadata for a product (used for related products).
     * Returns an array with keys: type, low, high, has_sale, regular, sale, is_bulk_only.
     */
    private function computePriceMetadata(Product $product): ?array
    {
        $variants = $product->variants ?? collect();
        $bulkTiers = collect();
        $basePrice = (float) $product->price;
        $salePrice = $product->sale_price ? (float) $product->sale_price : null;
        $hasSale = ($salePrice !== null && $salePrice < $basePrice && $salePrice > 0);

        // ----- Variant products -----
        $variantMin = null;
        $variantMax = null;
        if ($product->is_variant && $variants->isNotEmpty()) {
            $prices = [];
            foreach ($variants as $v) {
                $price = (float) ($v->sale_price ?? $v->price);
                if ($price > 0) $prices[] = $price;
            }
            if (!empty($prices)) {
                $variantMin = min($prices);
                $variantMax = max($prices);
            }
        }

        // ----- Bulkâ€‘only products (base price = 0 and bulk tiers exist) -----
        $isBulkOnly = ($basePrice == 0 && $bulkTiers->isNotEmpty());
        $bulkMin = null;
        $bulkMax = null;
        if ($isBulkOnly) {
            $unitPrices = [];
            foreach ($bulkTiers as $tier) {
                $price = (float) $tier->price_per_unit;
                if ($price > 0) $unitPrices[] = $price;
            }
            if (!empty($unitPrices)) {
                $bulkMin = min($unitPrices);
                $bulkMax = max($unitPrices);
            }
        }

        // Decide display type
        if ($variantMin !== null && $variantMin != $variantMax) {
            $displayType = 'variant_range';
            $displayLow = $variantMin;
            $displayHigh = $variantMax;
        } elseif ($isBulkOnly && $bulkMin !== null && $bulkMin != $bulkMax) {
            $displayType = 'bulk_range';
            $displayLow = $bulkMin;
            $displayHigh = $bulkMax;
        } elseif ($hasSale) {
            $displayType = 'sale';
            $displayLow = $salePrice;
            $displayHigh = $basePrice;
        } else {
            // For single variant or single tier, use simple price
            if ($variantMin !== null && $variantMin == $variantMax) {
                $displayType = 'simple';
                $displayLow = $variantMin;
                $displayHigh = null;
            } elseif ($isBulkOnly && $bulkMin !== null && $bulkMin == $bulkMax) {
                $displayType = 'simple';
                $displayLow = $bulkMin;
                $displayHigh = null;
            } elseif ($basePrice > 0) {
                $displayType = 'simple';
                $displayLow = $basePrice;
                $displayHigh = null;
            } else {
                // No valid price found
                return null;
            }
        }

        return [
            'type'          => $displayType,
            'low'           => $displayLow,
            'high'          => $displayHigh,
            'has_sale'      => $hasSale,
            'regular'       => $basePrice,
            'sale'          => $salePrice,
            'is_bulk_only'  => $isBulkOnly,
        ];
    }
}

