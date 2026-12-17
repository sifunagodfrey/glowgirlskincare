<?php

namespace App\Http\Controllers\Manage\Products;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manage\Products\StoreProductRequest;
use App\Http\Requests\Manage\Products\UpdateProductRequest;
use App\Models\Manage\Products\Brand;
use App\Models\Manage\Products\Category;
use App\Models\Manage\Products\Label;
use App\Models\Manage\Products\Media;
use App\Models\Manage\Products\Product;
use App\Models\Manage\Products\ProductAttribute;
use App\Models\Manage\Products\ProductAttributeValue;
use App\Models\Manage\Products\ProductVariant;
use App\Models\Manage\Products\ProductVariantAttribute;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\Client\ProductReview;
use App\Models\Store\Store;
use App\Services\StorefrontCatalogCache;
use App\Services\Catalog\ProductMerchandising;

class ProductsController extends Controller
{
    public function __construct(private ProductMerchandising $merchandising) {}

    // ---------------
    // List All Products
    // ---------------
    public function index()
    {
        $query = Product::with(['category', 'brand', 'label', 'categories', 'labels', 'variants:id,product_id,stock_quantity,price']);

        $stockQuantity = 'CASE WHEN su_products.is_variant = 1 '
            . 'THEN (SELECT CASE WHEN COUNT(*) > COUNT(stock_quantity) THEN NULL ELSE COALESCE(SUM(stock_quantity), 0) END FROM su_product_variants WHERE product_id = su_products.id) '
            . 'ELSE su_products.stock_quantity END';

        // ---------------
        // Handle Search
        // ---------------
        if (request('search')) {
            $search = request('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // ---------------
        // Handle Sidebar Filters
        // ---------------
        if (request('category_id')) {
            $query->inCategories([request()->integer('category_id')]);
        }
        if (request('brand_id')) {
            $query->where('brand_id', request('brand_id'));
        }
        if (request('label_id')) {
            $query->where('label_id', request('label_id'));
        }
        if (request('stock_status') === 'low') {
            $query->where('is_active', true)
                ->whereRaw("($stockQuantity) <= su_products.low_stock_threshold");
        }

        // ---------------
        // Handle Sort
        // ---------------
        match (request('sort', 'latest')) {
            'price_asc'  => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name_asc'   => $query->orderBy('name'),
            'stock_asc'  => $query->orderByRaw("($stockQuantity) ASC"),
            default      => $query->latest(),
        };

        // ---------------
        // Paginate
        // ---------------
        $perPage = max(1, min(100, request()->integer('per_page', 20)));
        $products = $query->paginate($perPage)->withQueryString();

        $categories = Category::withCount('catalogProducts as products_count')->orderBy('name')->get();
        $brands     = Brand::withCount('products')->orderBy('name')->get();
        $labels     = Label::withCount('products')->orderBy('name')->get();

        return view('manage.products.all.index', compact('products', 'categories', 'brands', 'labels'));
    }

    // ---------------
    // Show Single Product
    // ---------------
    public function show(string $id)
    {
        $product = Product::with([
            'category',
            'brand',
            'label',
            'categories',
            'labels',
            'variants.variantAttributes.attributeValue',
            'variants.variantAttributes.attribute',
            'reviews.user',
            'media',
            'flashSale',
        ])->findOrFail($id);

        return view('manage.products.all.show', compact('product'));
    }

    // ---------------
    // Show Create Form
    // ---------------
    public function create()
    {
        $categories = Category::whereNull('parent_id')->with('children')->orderBy('name')->get();
        $brands     = Brand::orderBy('name')->get();
        $labels     = Label::orderBy('name')->get();

        return view('manage.products.add.create', compact('categories', 'brands', 'labels') + $this->merchandising->form());
    }

    // ---------------
    // Helpers
    // ---------------

    // ---------------
    // Generate incrementing product SKU - NAW- + 8-digit sequence starting at 111000.
    // Ignores old name-prefix format (NAW-XXX-RANDOM) so the sequence starts clean.
    // ---------------
    private function generateSku(string $name): string
    {
        $last   = DB::table('su_products')
            ->where('sku', 'like', 'GGS-%')
            ->orderByDesc('id')
            ->value('sku');
        $suffix = $last ? substr($last, 4) : null;
        $next   = ($suffix && ctype_digit($suffix)) ? ((int) $suffix + 1) : 111000;

        return 'GGS-' . str_pad($next, 8, '0', STR_PAD_LEFT);
    }

    // ---------------
    // Generate incrementing variant SKU - NAWV- + 8-digit sequence starting at 111000.
    // Separate prefix from products so variants are distinguishable at a glance.
    // ---------------
    private function generateVariantSku(string $label): string
    {
        $last   = DB::table('su_product_variants')
            ->where('sku', 'like', 'GGSV-%')
            ->orderByDesc('id')
            ->value('sku');
        $suffix = $last ? substr($last, 5) : null;
        $next   = ($suffix && ctype_digit($suffix)) ? ((int) $suffix + 1) : 111000;

        return 'GGSV-' . str_pad($next, 8, '0', STR_PAD_LEFT);
    }

    // ---------------
    // Media Library - JSON list of all uploaded product images for the picker modal
    // ---------------
    public function mediaLibrary(): \Illuminate\Http\JsonResponse
    {
        $items = Media::where('type', 'image')
            ->orderByDesc('created_at')
            ->limit(200)
            ->get(['id', 'file_path']);

        return response()->json($items->map(fn ($m) => [
            'id'   => $m->id,
            'path' => $m->file_path,
            'url'  => asset($m->file_path),
        ]));
    }

    // ---------------
    // Get the category flagged as default (is_default = 1), used whenever
    // a product is saved with no category selected. Null if none is set.
    // ---------------
    private function defaultCategoryId(): ?int
    {
        return Category::where('is_default', true)->value('id');
    }

    // ---------------
    // Save a Single Variant Image - returns the stored relative path
    // ---------------
    private function saveVariantImage(UploadedFile $file): string
    {
        $destination = public_path('uploads/products/images');
        if (! is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $name     = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $filename = sprintf('%s-%s.%s', time(), $name ?: 'variant', $file->getClientOriginalExtension());

        if (! @copy($file->getRealPath(), $destination . DIRECTORY_SEPARATOR . $filename)) {
            throw new \RuntimeException('Unable to save variant image: ' . $filename);
        }
        $filename = app(\App\Services\StorefrontImageOptimizer::class)->finalize($destination, $filename, 1400, 1400);

        return 'uploads/products/images/' . $filename;
    }

    // ---------------
    // Save a Single Gallery Image - returns the stored relative path
    // ---------------
    private function saveGalleryImage(UploadedFile $file): string
    {
        if (! $file->isValid()) {
            throw new \RuntimeException('Uploaded gallery image is not valid. Error: ' . $file->getError());
        }

        $destination = public_path('uploads/products/images');
        if (! is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $name     = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $filename = sprintf('%s-%s.%s', time(), $name ?: 'image', $file->getClientOriginalExtension());

        if (! @copy($file->getRealPath(), $destination . DIRECTORY_SEPARATOR . $filename)) {
            throw new \RuntimeException('Unable to save gallery image: ' . $filename);
        }
        $filename = app(\App\Services\StorefrontImageOptimizer::class)->finalize($destination, $filename, 1600, 1600);

        return 'uploads/products/images/' . $filename;
    }

    private function saveThumbnail(UploadedFile $file): string
    {
        if (! $file->isValid()) {
            throw new \RuntimeException('Uploaded thumbnail is not valid. Error: ' . $file->getError());
        }

        $tmpPath = $file->getRealPath() ?: $file->getPathname();
        if (! $tmpPath || ! file_exists($tmpPath)) {
            throw new \RuntimeException('Uploaded temporary file is missing: ' . $tmpPath);
        }

        $destination = public_path('uploads/products/images');
        if (! is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $filename = sprintf('%s-%s.%s', time(), $name ?: 'thumbnail', $file->getClientOriginalExtension());
        $destinationPath = $destination . DIRECTORY_SEPARATOR . $filename;

        if (! @copy($tmpPath, $destinationPath)) {
            throw new \RuntimeException(sprintf('Unable to save uploaded thumbnail from [%s] to [%s].', $tmpPath, $destinationPath));
        }

        $filename = app(\App\Services\StorefrontImageOptimizer::class)->finalize($destination, $filename, 1200, 1200);
        return 'uploads/products/images/' . $filename;
    }

    // ---------------
    // Store New Product
    // ---------------
    public function store(StoreProductRequest $request)
    {
        $attributes = $this->validateVariantSelection($request);

        $variantStocks = $attributes ? $this->variantStocks($request) : [];

        return $this->merchandising->transact($request, fn ($videoPath) =>
            $this->createProduct($request, $attributes, $variantStocks, $videoPath));
    }

    private function createProduct(StoreProductRequest $request, array $attributes, array $variantStocks, ?string $videoPath)
    {
        // ---------------
        // Generate Unique Slug
        // ---------------
        $slug         = Str::slug($request->name);
        $originalSlug = $slug;
        $i            = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $i++;
        }

        // ---------------
        // Handle Thumbnail - file upload takes priority over library selection
        // ---------------
        $thumbnailPath = null;
        if ($request->hasFile('thumbnail') && $request->file('thumbnail')->isValid()) {
            $thumbnailPath = $this->saveThumbnail($request->file('thumbnail'));
        } elseif ($request->filled('thumbnail_library')) {
            $thumbnailPath = $request->thumbnail_library;
        }

        // ---------------
        // Resolve base pricing from selling and strike-through inputs
        // ---------------
        $pricing = $request->boolean('is_variant')
            ? $this->resolvePricing(null, null)
            : $this->resolvePricing($request->selling_price, $request->strikethrough_price);

        $categoryIds = array_values(array_unique($request->validated('category_ids') ?? []));
        if (empty($categoryIds)) {
            $categoryIds = array_filter([$this->defaultCategoryId()]);
        }

        $product = Product::create([
            'name'                 => $request->name,
            'slug'                 => $slug,
            'category_id'          => $categoryIds[0] ?? null,
            'brand_id'             => $request->brand_id,
            'label_id'             => $request->input('label_ids.0'),
            'sku'                  => $request->filled('sku') ? $request->sku : $this->generateSku($request->name),
            'price'                => $pricing['price'],
            'sale_price'           => $pricing['sale_price'],
            'cost_price'           => $request->boolean('is_variant') ? null : $request->cost_price,
            'min_price'            => $request->boolean('is_variant') ? null : $request->min_price,
            // Blank means stock is not tracked (always in stock).
            'stock_quantity'       => $attributes ? $this->totalStock($variantStocks) : $this->blankToNull($request->input('stock_quantity')),
            'currency'             => $request->currency,
            'condition'            => 'new',
            'condition_notes'      => null,
            'is_variant'           => $request->boolean('is_variant'),
            'is_vat_exempt'        => $request->boolean('is_vat_exempt'),
            'is_active'            => $this->publishedStatus($request, true),
            'is_backorder'         => $request->boolean('is_backorder'),
            'weight'               => $request->weight,
            'length'               => $request->length,
            'width'                => $request->width,
            'height'               => $request->height,
            'short_description'    => $request->short_description,
            'detailed_description' => $request->detailed_description,
            ...$request->safe()->only(['specifications']),
            'thumbnail'            => $thumbnailPath,
        ]);

        $product->categories()->sync($categoryIds);
        $product->labels()->sync($request->input('label_ids', []));
        if ($request->boolean('stores_present')) {
            $product->stores()->sync($this->resolveStoreIds($request));
        }
        // ---------------
        // Save Gallery Images to su_media (uploaded files)
        // ---------------
        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $galleryFile) {
                if ($galleryFile && $galleryFile->isValid()) {
                    $path = $this->saveGalleryImage($galleryFile);
                    Media::create([
                        'product_id' => $product->id,
                        'type'       => 'image',
                        'file_path'  => $path,
                        'caption'    => null,
                        'position'   => 0,
                    ]);
                }
            }
        }

        // ---------------
        // Save Gallery Images to su_media (selected from media library)
        // ---------------
        foreach ($request->input('gallery_library', []) as $libraryPath) {
            if ($libraryPath) {
                Media::create([
                    'product_id' => $product->id,
                    'type'       => 'image',
                    'file_path'  => $libraryPath,
                    'caption'    => null,
                    'position'   => 0,
                ]);
            }
        }

        // ---------------
        // Save Attributes and Generated Variants
        // ---------------
        if ($attributes) {
            $this->saveVariants($product, $attributes, $request->input('variants'), $request->file('variants', []), $variantStocks);
        }

        $this->merchandising->sync($product, $request, $videoPath);

        return $this->productSaved($request, $product, 'created', $request->input('publish_action') === 'draft' ? $product->id : null);
    }

    private function variantStocks(Request $request, array $existingVariants = []): array
    {
        $stocks = [];
        foreach ($request->input('variants', []) as $index => $row) {
            $code = $row['variant_code'];
            $current = $this->blankToNull(($existingVariants[$code] ?? null)?->stock_quantity);
            $stocks[$code] = $this->resolveStock($row, 'stock', 'stock_before', $current, "variants.$index.stock");
        }
        if (array_sum($stocks) > 2147483647) {
            throw ValidationException::withMessages(['variants' => 'The combined variant stock quantity is too high.']);
        }

        return $stocks;
    }

    private function blankToNull($value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }

    // One untracked variant makes the whole product untracked.
    private function totalStock(array $stocks): ?int
    {
        return in_array(null, $stocks, true) ? null : array_sum($stocks);
    }

    private function resolveStock(array $input, string $key, string $beforeKey, ?int $current, string $field): ?int
    {
        if (! array_key_exists($key, $input)) {
            return $current;
        }

        $requested = $this->blankToNull($input[$key]);
        if (array_key_exists($beforeKey, $input)) {
            $original = $this->blankToNull($input[$beforeKey]);

            // An unchanged quantity must not overwrite orders placed while the form was open.
            if ($requested === $original) {
                return $current;
            }

            if ($original !== $current && $requested !== $current) {
                $now = $current ?? 'blank';
                throw ValidationException::withMessages([
                    $field => "Stock changed while this page was open. The current quantity is $now. Reopen the editor and try again.",
                ]);
            }
        }

        return $requested;
    }

    // ---------------
    // Show Edit Form
    // ---------------
    public function edit(string $id)
    {
        $product = Product::with([
            'attributes' => fn ($query) => $query->orderBy('id'),
            'attributes.values' => fn ($query) => $query->orderBy('id'),
            'variants.variantAttributes.attributeValue',
            'variants.variantAttributes.attribute',
            'media',
            'categories',
            'labels',
        ])->findOrFail($id);

        $categories = Category::whereNull('parent_id')->with('children')->orderBy('name')->get();
        $brands     = Brand::orderBy('name')->get();
        $labels     = Label::orderBy('name')->get();

        return view('manage.products.all.edit', compact('product', 'categories', 'brands', 'labels') + $this->merchandising->form($product));
    }

    // ---------------
    // Update Product
    // ---------------
    public function update(UpdateProductRequest $request, string $id)
    {
        return $this->merchandising->transact($request, function ($videoPath) use ($request, $id) {
            $product = Product::query()->lockForUpdate()->findOrFail($id);
            $attributes = $this->validateVariantSelection($request, $product);

            return $this->updateProduct($request, $product, $attributes, $videoPath);
        });
    }

    private function updateProduct(UpdateProductRequest $request, Product $product, array $attributes, ?string $videoPath)
    {
        $id = $product->id;

        // ---------------
        // Store availability: refuse to un-assign a store that still holds
        // stock of this product, otherwise that stock becomes invisible.
        // ---------------
        $newStoreIds = $request->boolean('stores_present') ? $this->resolveStoreIds($request) : null;
        $blocked = $newStoreIds !== null ? $this->storesStillHoldingStock($product, $newStoreIds) : collect();

        if ($blocked->isNotEmpty()) {
            throw ValidationException::withMessages([
                'store_ids' => 'Cannot remove this product from: ' .
                    $blocked->map(fn ($r) => "{$r->name} ({$r->qty} in stock)")->implode(', ') .
                    '. Transfer or adjust that stock first.',
            ]);
        }

        $existingVariants = $product->variants()->orderBy('id')->lockForUpdate()->get()->toBase()->keyBy('variant_code');
        $variantStocks = $attributes ? $this->variantStocks($request, $existingVariants->all()) : [];
        $stock = $attributes ? $this->totalStock($variantStocks) : $this->resolveStock(
            $request->all(),
            'stock_quantity',
            'stock_before',
            $product->is_variant ? null : $this->blankToNull($product->stock_quantity),
            'stock_quantity',
        );
        $submittedCodes = array_keys($variantStocks);
        $removedVariants = $existingVariants->except($submittedCodes);
        $removedStockKeys = $removedVariants->pluck('id');
        if (! $product->is_variant && $attributes) {
            $removedStockKeys->push(0);
        }
        if ($removedStockKeys->isNotEmpty() && $product->storeStockRows()
            ->whereIn('variant_id', $removedStockKeys)
            ->where(fn ($query) => $query->where('quantity', '>', 0)->orWhere('reserved_quantity', '>', 0))
            ->exists()) {
            throw ValidationException::withMessages([
                'variants' => 'Remove or transfer stock on the affected product or variants before saving this change.',
            ]);
        }

        // ---------------
        // Regenerate Slug Only If Name Changed
        // ---------------
        $slug = $product->slug;
        if ($request->name !== $product->name) {
            $slug         = Str::slug($request->name);
            $originalSlug = $slug;
            $i            = 1;
            while (Product::where('slug', $slug)->where('id', '!=', $id)->exists()) {
                $slug = $originalSlug . '-' . $i++;
            }
        }

        // ---------------
        // Handle Thumbnail - file upload takes priority over library selection
        // ---------------
        $oldThumbnail  = $product->thumbnail;
        $thumbnailPath = $product->thumbnail;
        if ($request->hasFile('thumbnail') && $request->file('thumbnail')->isValid()) {
            $thumbnailPath = $this->saveThumbnail($request->file('thumbnail'));
        } elseif ($request->filled('thumbnail_library')) {
            $thumbnailPath = $request->thumbnail_library;
        } elseif ($request->boolean('remove_thumbnail')) {
            // ---------------
            // Remove the saved thumbnail
            // ---------------
            $thumbnailPath = null;
        }

        // ---------------
        // Resolve base pricing from selling and strike-through inputs
        // ---------------
        $pricing = $request->boolean('is_variant')
            ? $this->resolvePricing(null, null)
            : $this->resolvePricing($request->selling_price, $request->strikethrough_price);

        // ---------------
        // Update Product Record
        // ---------------
        $categoryIds = array_values(array_unique($request->validated('category_ids') ?? []));
        if (empty($categoryIds)) {
            $categoryIds = array_filter([$this->defaultCategoryId()]);
        }

        $product->update([
            'name'                 => $request->name,
            'slug'                 => $slug,
            'category_id'          => $categoryIds[0] ?? null,
            'brand_id'             => $request->brand_id,
            'label_id'             => $request->input('label_ids.0'),
            'sku'                  => $request->filled('sku') ? $request->sku : $product->sku,
            'price'                => $pricing['price'],
            'sale_price'           => $pricing['sale_price'],
            'cost_price'           => $request->boolean('is_variant') ? null : $request->cost_price,
            'min_price'            => $request->boolean('is_variant') ? null : $request->min_price,
            'stock_quantity'       => $stock,
            'currency'             => $request->currency,
            'is_variant'           => $request->boolean('is_variant'),
            'is_vat_exempt'        => $request->boolean('is_vat_exempt'),
            'is_active'            => $this->publishedStatus($request, $product->is_active),
            'is_backorder'         => $request->boolean('is_backorder', (bool) $product->is_backorder),
            'weight'               => $request->weight,
            'length'               => $request->length,
            'width'                => $request->width,
            'height'               => $request->height,
            'short_description'    => $request->short_description,
            'detailed_description' => $request->detailed_description,
            ...$request->safe()->only(['specifications']),
            'thumbnail'            => $thumbnailPath,
        ]);

        // ---------------
        // Delete the old thumbnail file if it was removed
        // ---------------
        if ($oldThumbnail && $thumbnailPath === null) {
            DB::afterCommit(fn () => $this->deleteImageFileIfUnused($oldThumbnail));
        }

        $product->categories()->sync($categoryIds);
        $product->labels()->sync($request->input('label_ids', []));
        if ($newStoreIds !== null) {
            $product->stores()->sync($newStoreIds);
        }

        // ---------------
        // Append New Gallery Images to su_media (uploaded files; existing are kept)
        // ---------------
        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $galleryFile) {
                if ($galleryFile && $galleryFile->isValid()) {
                    $path = $this->saveGalleryImage($galleryFile);
                    Media::create([
                        'product_id' => $product->id,
                        'type'       => 'image',
                        'file_path'  => $path,
                        'caption'    => null,
                        'position'   => 0,
                    ]);
                }
            }
        }

        // ---------------
        // Append Gallery from Media Library Selections
        // ---------------
        foreach ($request->input('gallery_library', []) as $libraryPath) {
            if ($libraryPath) {
                Media::create([
                    'product_id' => $product->id,
                    'type'       => 'image',
                    'file_path'  => $libraryPath,
                    'caption'    => null,
                    'position'   => 0,
                ]);
            }
        }

        // ---------------
        // Remove Gallery Images Flagged for Deletion
        // ---------------
        $removeIds = array_filter(array_map('intval', (array) $request->input('remove_gallery_ids', [])));
        if (! empty($removeIds)) {
            $toRemove = Media::where('product_id', $product->id)->where('type', 'image')->whereIn('id', $removeIds)->get();
            foreach ($toRemove as $media) {
                $path = $media->file_path;
                $media->delete();
                DB::afterCommit(fn () => $this->deleteImageFileIfUnused($path));
            }
        }

        ProductVariantAttribute::whereIn('variant_id', $existingVariants->pluck('id'))->delete();
        ProductVariant::whereIn('id', $removedVariants->pluck('id'))->delete();

        $attributeIds = $product->attributes()->pluck('id');
        ProductAttributeValue::whereIn('attribute_id', $attributeIds)->delete();
        $product->attributes()->delete();

        if ($attributes) {
            $this->saveVariants($product, $attributes, $request->input('variants'), $request->file('variants', []), $variantStocks, $existingVariants->all());
        }

        $this->merchandising->sync($product, $request, $videoPath);

        return $this->productSaved($request, $product, 'updated', $id);
    }

    private function publishedStatus(Request $request, bool $default): bool
    {
        return match ($request->input('publish_action')) {
            'draft' => false,
            'publish' => true,
            default => $request->boolean('is_active', $default),
        };
    }

    private function productSaved(Request $request, Product $product, string $fallback, ?int $productId = null)
    {
        DB::afterCommit(fn () => StorefrontCatalogCache::invalidate());

        $action = match ($request->input('publish_action')) {
            'draft' => 'saved as a draft',
            'publish' => 'published',
            default => $fallback,
        };
        $message = 'Product "' . $product->name . '" ' . $action . '.';

        $route = $productId ? 'manage.products.all.edit' : 'manage.products.all.index';
        $parameters = $productId ? ['id' => $productId] : [];
        $redirect = redirect()->route($route, $parameters)->with('success', $message);

        return $request->expectsJson()
            ? response()->json(['redirect' => $redirect->getTargetUrl()])
            : $redirect;
    }

    private function validateVariantSelection(Request $request, ?Product $product = null): array
    {
        if (! $request->boolean('is_variant')) {
            return [];
        }

        $catalog = DB::table('su_filter_groups as g')
            ->join('su_filter_options as o', 'o.filter_group_id', '=', 'g.id')
            ->where('g.name', '!=', 'Price')
            ->get(['g.name', 'o.value'])->groupBy('name');

        // Existing custom attributes and values remain valid on their own product.
        $previous = $product ? $product->attributes()->with('values')->get()->keyBy('name') : collect();
        $attributes = [];
        foreach ($request->input('attributes', []) as $index => $input) {
            $name = trim($input['name']);
            $values = array_values(array_unique(array_filter(
                array_map('trim', explode(',', $input['values'])),
                fn ($value) => $value !== ''
            )));
            $allowed = $catalog->get($name, collect())->pluck('value')
                ->merge($previous->get($name)?->values->pluck('value') ?? [])->all();
            if (isset($attributes[$name]) || ! $values || array_diff($values, $allowed)) {
                throw ValidationException::withMessages([
                    "attributes.$index.values" => "Choose a filter once and select valid values for it ($name).",
                ]);
            }
            $attributes[$name] = $values;
        }

        $codes = array_column($request->input('variants') ?? [], 'variant_code');
        $allowed = array_values($attributes);
        if (!$allowed || !$codes) {
            throw ValidationException::withMessages(['variants' => 'Select the product attributes and add at least one variant.']);
        }
        foreach ($codes as $code) {
            if (mb_strlen($code) > 150 || $this->variantValues($code, $allowed) === null) {
                throw ValidationException::withMessages(['variants' => 'Each variant must identify exactly one valid value for every selected attribute.']);
            }
        }

        return $attributes;
    }

    private function variantValues(string $code, array $axes): ?array
    {
        $remaining = [$code => []];
        foreach ($axes as $index => $values) {
            $last = $index === array_key_last($axes);
            $matches = [];
            foreach ($remaining as $suffix => $matched) {
                foreach ($values as $value) {
                    if ($last ? (string) $suffix === $value : str_starts_with((string) $suffix, $value.' / ')) {
                        $next = $last ? '' : substr((string) $suffix, strlen($value) + 3);
                        $matches[$next] ??= [...$matched, $value];
                    }
                }
            }
            $remaining = $matches;
        }

        return $remaining[''] ?? null;
    }

    // ---------------
    // Map the admin-facing price inputs onto the storage columns.
    // The customer pays COALESCE(sale_price, price); when a strike-through
    // price is provided it is stored in `price` and the selling price in
    // `sale_price` so the storefront shows it crossed out.
    // ---------------
    private function resolvePricing($sellingPrice, $strikethroughPrice): array
    {
        $selling = ($sellingPrice !== null && $sellingPrice !== '') ? (float) $sellingPrice : null;
        $strike  = ($strikethroughPrice !== null && $strikethroughPrice !== '') ? (float) $strikethroughPrice : null;

        if ($selling === null) {
            return ['price' => null, 'sale_price' => null];
        }

        if ($strike !== null && $strike > $selling) {
            return ['price' => $strike, 'sale_price' => $selling];
        }

        return ['price' => $selling, 'sale_price' => null];
    }

    private function saveVariants(Product $product, array $attributes, array $variantData, array $variantFiles, array $variantStocks, array $existingVariants = []): void
    {
        // ---------------
        // Index uploaded images by variant code.
        // ---------------
        $variantFilesByCode = [];
        foreach ($variantData as $i => $row) {
            $code = $row['variant_code'] ?? '';
            if ($code !== '' && isset($variantFiles[$i]['image'])) {
                $file = $variantFiles[$i]['image'];
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $variantFilesByCode[$code] = $file;
                }
            }
        }

        $attributeValueSets = [];
        foreach ($attributes as $attrName => $values) {
            $attribute = ProductAttribute::create([
                'product_id' => $product->id,
                'name'       => (string) $attrName,
                'slug'       => Str::slug((string) $attrName),
            ]);

            $valueRecords = [];
            foreach ($values as $val) {
                $valueRecord = ProductAttributeValue::create([
                    'attribute_id' => $attribute->id,
                    'value'        => $val,
                    'slug'         => \Illuminate\Support\Str::slug($val),
                ]);
                $valueRecords[] = $valueRecord;
            }
            $attributeValueSets[] = $valueRecords;
        }

        // Match submitted variant rows by variant_code label
        $variantDataByCode = [];
        foreach ($variantData as $row) {
            $code = $row['variant_code'] ?? '';
            if ($code !== '') {
                $variantDataByCode[$code] = $row;
            }
        }

        $axisValues = array_values($attributes);
        foreach ($variantDataByCode as $label => $submitted) {
            $combo = [];
            foreach ($this->variantValues($label, $axisValues) as $index => $value) {
                foreach ($attributeValueSets[$index] as $record) {
                    if ($record->value === $value) {
                        $combo[] = $record;
                        break;
                    }
                }
            }

            $valueIds = array_map(fn($v) => $v->id, $combo);
            sort($valueIds);
            $signature = hash('sha256', implode(',', $valueIds));

            $existingVariant = $existingVariants[$label] ?? null;
            $variantImagePath = isset($variantFilesByCode[$label])
                ? $this->saveVariantImage($variantFilesByCode[$label])
                : $existingVariant?->image;

            // ---------------
            // Resolve variant SKU - use the submitted value if it is non-empty and not already
            // taken; otherwise generate a guaranteed-unique one to avoid uq_variant_sku violations
            // ---------------
            $rawSku     = trim($submitted['sku'] ?? '');
            $skuTaken = $rawSku !== '' && ProductVariant::where('sku', $rawSku)
                ->when($existingVariant, fn ($query) => $query->where('id', '!=', $existingVariant->id))
                ->exists();
            $variantSku = $rawSku !== '' && ! $skuTaken
                ? $rawSku
                : ($existingVariant?->sku ?? $this->generateVariantSku($label));

            $variantPricing = $this->resolvePricing(
                $submitted['selling_price'] ?? null,
                $submitted['strikethrough_price'] ?? null
            );

            $variant = $existingVariant ?? new ProductVariant();
            $variant->fill([
                'product_id'        => $product->id,
                'variant_code'      => $label,
                'sku'               => $variantSku,
                'price'             => $variantPricing['price'],
                'sale_price'        => $variantPricing['sale_price'],
                'cost_price'        => ($submitted['cost_price'] ?? '') !== '' ? $submitted['cost_price'] : null,
                'min_price'         => ($submitted['min_price'] ?? '') !== '' ? $submitted['min_price'] : null,
                'stock_quantity'    => $variantStocks[$label],
                'variant_signature' => $signature,
                'image'             => $variantImagePath,
            ])->save();

            foreach ($combo as $attrValue) {
                ProductVariantAttribute::create([
                    'variant_id'         => $variant->id,
                    'attribute_id'       => $attrValue->attribute_id,
                    'attribute_value_id' => $attrValue->id,
                ]);
            }
        }
    }

    // ---------------
    // Delete Product
    // ---------------
    public function destroy(string $id)
    {
        $name = DB::transaction(function () use ($id) {
            $product = Product::query()->lockForUpdate()->findOrFail($id);
            $this->merchandising->removeVideos($product->media()->where('type', 'video')->get());
            $product->delete();

            return $product->name;
        });

        return redirect()->route('manage.products.all.index')
            ->with('success', 'Product "' . $name . '" deleted successfully.');
    }

    /**
     * Toggle product active status (activate/deactivate).
     */
    public function toggleActive(Request $request, string $id)
    {
        return DB::transaction(function () use ($id) {
            $product = Product::query()->lockForUpdate()->findOrFail($id);
            if (!$product->is_active && ($product->is_variant
                ? (!$product->variants()->exists() || $product->variants()->whereNull('price')->exists())
                : $product->price === null)) {
                return back()->withErrors(['price' => 'Enter a selling price for the product and each variant before publishing.']);
            }

            $product->update(['is_active' => !$product->is_active]);
            $status = $product->is_active ? 'published' : 'unpublished';

            return back()->with('success', "Product \"{$product->name}\" has been {$status}.");
        });
    }

    // ---------------
    // Update Product Review Status (approve/reject/pending)
    // ---------------
    public function updateReviewStatus(Request $request, int $reviewId)
    {
        $review = ProductReview::findOrFail($reviewId);
        $request->validate(['status' => 'required|in:pending,approved,rejected']);
        $review->update(['status' => $request->status]);

        return back()->with('success', 'Review status updated.');
    }

    // ---------------
    // Inline Editor Media Upload - used by Quill's image/video toolbar buttons
    // on the Detailed Description editor
    // ---------------
    public function uploadMedia(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,webp,gif,avif,mp4,webm,ogg|max:20480',
        ]);

        $file = $request->file('file');

        $destination = public_path('uploads/products/images');
        if (! is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $name     = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $filename = sprintf('%s-%s.%s', Str::uuid(), $name ?: 'media', $file->extension());

        if (! @copy($file->getRealPath(), $destination . DIRECTORY_SEPARATOR . $filename)) {
            return response()->json(['error' => 'Upload failed.'], 500);
        }

        $filename = app(\App\Services\StorefrontImageOptimizer::class)->finalize($destination, $filename, 1600, 1600);
        return response()->json(['url' => asset('uploads/products/images/' . $filename)]);
    }

    // ---------------
    // Resolve an explicit store assignment from legacy product forms.
    // ---------------
    private function resolveStoreIds(Request $request): array
    {
        $all = Store::pluck('id')->map(fn ($v) => (int) $v)->all();

        $picked = array_map('intval', (array) $request->input('store_ids', []));

        return array_values(array_intersect($all, $picked));
    }

    // ---------------
    // Stores the product is being removed from that still hold stock of it.
    // ---------------
    private function storesStillHoldingStock(Product $product, array $newStoreIds)
    {
        $removed = $product->stores()->pluck('su_stores.id')
            ->map(fn ($v) => (int) $v)
            ->diff($newStoreIds)
            ->values()
            ->all();

        if (empty($removed)) {
            return collect();
        }

        return DB::table('su_store_stock as ss')
            ->join('su_stores as s', 's.id', '=', 'ss.store_id')
            ->where('ss.product_id', $product->id)
            ->whereIn('ss.store_id', $removed)
            ->groupBy('ss.store_id', 's.name')
            ->havingRaw('SUM(ss.quantity) > 0')
            ->select('s.name', DB::raw('SUM(ss.quantity) as qty'))
            ->get();
    }

    // ---------------
    // Delete an uploaded image file only when no record still references it
    // ---------------
    private function deleteImageFileIfUnused(?string $path): void
    {
        if (! $path || str_contains($path, '..') || ! str_starts_with($path, 'uploads/products/images/')) {
            return;
        }

        $inUse = DB::table('su_media')->where('file_path', $path)->exists()
            || DB::table('su_products')->where('thumbnail', $path)->exists()
            || DB::table('su_product_variants')->where('image', $path)->exists();

        if ($inUse) {
            return;
        }

        $fullPath = public_path($path);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }    
}


