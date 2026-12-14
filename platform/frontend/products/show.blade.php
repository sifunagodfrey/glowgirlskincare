@extends('frontend.layouts.app')

@php
    $summaryHtml = \App\Support\ProductSummary::html($product->short_description);
    $summaryText = \App\Support\ProductSummary::text($summaryHtml);
    $productSeo = app(\App\Services\AiSeo\ProductStorefrontSeo::class);
    $seoMetadata = $productSeo->metadata($product);
    $seoTitle = $seoMetadata['title'] ?? (\App\Services\AiSeo\ProductMetaTitle::forProduct(null, $product->name) . ' | Glowgirl Skincare');
    $seoDescription = filled($seoMetadata['description'] ?? null)
        ? $seoMetadata['description']
        : ($summaryText !== ''
            ? \Illuminate\Support\Str::limit($summaryText, 155, '…')
            : 'Buy ' . $product->name . ' at Glowgirl Skincare in Kenya. Order online or message us on WhatsApp.');
    $seoImage = $product->thumbnail
        ? asset(str_starts_with($product->thumbnail, 'uploads/') ? $product->thumbnail
            : 'uploads/products/images/' . $product->thumbnail)
        : \App\Models\Core\Setting::siteBranding()['share_image'];
@endphp

@section('title', e($seoTitle))
@section('meta_description', e($seoDescription))
@section('og_title', e($seoTitle))
@section('og_description', e($seoDescription))
@section('og_image', $seoImage)

    @push('styles')
        <style>
            #product-description video {
                max-width: 100%;
                height: auto;
            }

            #product-description iframe {
                max-width: 100%;
            }
        </style>
    @endpush

@section('content')
    @include('frontend.partials.seo-view-beacon', ['viewKind' => 'product', 'viewId' => $product->id])

    @php
        $minBulkQty = $bulkTiersJson->isNotEmpty() ? $bulkTiersJson->min('min_quantity') : 1;

        $attributeGroups = collect($attrGroups)
            ->reject(
                fn($group) => preg_match(
                    '/^\s*(?:operating[\s_-]*system(?:\s*\(os\))?|o\.?s\.?)\s*$/i',
                    $group['name'],
                ),
            )
            ->sortBy(fn($group) => \App\Support\ColorSwatch::isColorGroup($group['name']) ? 0 : 1);
        $visibleAttributeIds = $attributeGroups->keys()->map(fn($id) => (string) $id)->values();
        $colorGroup = $attributeGroups->first(fn($group) => \App\Support\ColorSwatch::isColorGroup($group['name']));
        $colorAttributeId = $colorGroup['id'] ?? null;
        $variantValues = $variantsJson
            ->pluck('attrs')
            ->flatten(1)
            ->filter(fn($attr) => $attr['value'] !== '')
            ->groupBy('attribute_id')
            ->map(fn($attributes) => $attributes->pluck('value')->unique()->values());
        $variantColors = $colorAttributeId !== null ? $variantValues->get($colorAttributeId, collect()) : collect();
        $defaultVariant = $product->is_variant
            ? $variantsJson->firstWhere('id', request()->integer('variant')) ??
                ($variantsJson->firstWhere('stock_quantity', '>', 0) ?? $variantsJson->first())
            : null;
        $initialImage = $defaultVariant['image'] ?? $allImages[0];
        $schema = request()->filled('variant')
            ? []
            : $productSeo->schema(
                $product,
                $seoMetadata,
                $defaultVariant,
                (float) ($defaultVariant['sale_price'] ?? ($defaultVariant['price'] ?? $basePrice)),
                (int) ($defaultVariant['stock_quantity'] ?? $baseStock),
                (float) $currencyRate,
                (string) $activeCurrency,
                $initialImage === asset('public/images/placeholder.png') ? '' : $initialImage,
            );

        $swatchColor = fn(string $label) => \App\Support\ColorSwatch::resolve(
            $label,
            $configuredColorSwatches->get(\App\Support\ColorSwatch::key($label)),
        );
        $colorOptions = collect($colorGroup['values'] ?? [])
            ->intersect($variantColors)
            ->merge($variantColors)
            ->unique()
            ->map(fn($value) => ['value' => $value, 'swatch' => $swatchColor($value)])
            ->values();

        $attributeOptions = $attributeGroups
            ->map(function ($group, $id) use ($colorAttributeId, $variantValues, $colorOptions) {
                $isColor = (string) $id === (string) $colorAttributeId;
                $configuredOptions = collect($group['values'])
                    ->filter(fn($value) => trim($value) !== '')
                    ->unique()
                    ->values();
                $options = $variantValues->get($id, $configuredOptions);

                if ($isColor && ($colorOptions->isNotEmpty() || $configuredOptions->count() !== 1)) {
                    $options = $colorOptions->pluck('value');
                }

                return ['name' => $isColor ? 'Color' : $group['name'], 'isColor' => $isColor, 'options' => $options];
            })
            ->filter(fn($group) => $group['options']->isNotEmpty());
        [$fixedAttributes, $selectableAttributes] = $attributeOptions->partition(
            fn($group) => $group['options']->count() === 1,
        );
    @endphp

    {{-- Alpine root: all pricing, variant, bulk-tier and cart logic lives here --}}
    <div x-data="{
        activeImage: @js($initialImage),
        activeGalleryKey: null,
        productImages: @js(array_values(array_unique($allImages))),
        colorAttributeId: @js($colorAttributeId),
        colorOptions: @js($colorOptions),
        visibleAttributeIds: @js($visibleAttributeIds),
        imageLoading: false,
        imageRequestId: 0,
        switchImage(url) {
            if (!url) return;
            const requestId = ++this.imageRequestId;
            this.imageLoading = url !== this.activeImage;
            if (!this.imageLoading) return;
            const preload = new Image();
            preload.onload = () => {
                if (requestId === this.imageRequestId) {
                    this.activeImage = url;
                    this.imageLoading = false;
                }
            };
            preload.onerror = () => { if (requestId === this.imageRequestId) this.imageLoading = false; };
            preload.src = url;
        },
        open: { description: true },
        qty: {{ $minBulkQty }},
        selectedAttrs: {},
        selectedVariantId: null,
        variants: @js($variantsJson),
        wishlistVariantIds: @js($wishlistVariantIds),
        wishlistLoading: false,
        preselectVariant() {
            const first = this.variants.find(variant => variant.id === @js($defaultVariant['id'] ?? null));
            if ({{ $product->is_variant ? 'true' : 'false' }} && first) {
                this.selectVariant(first);
            } else {
                this.selectGalleryEntry(this.galleryEntries[0]);
            }
        },
        variantColor(variant) {
            return variant.attrs.find(attr => String(attr.attribute_id) === String(this.colorAttributeId))?.value;
        },
        variantForAttribute(id, value) {
            const attributeId = String(id);
            const matchesValue = (variant, key, option) => variant.attrs.some(attr =>
                String(attr.attribute_id) === key && attr.value === option
            );
            const matches = this.variants.filter(variant => matchesValue(variant, attributeId, value));
            const otherSelections = Object.entries(this.selectedAttrs).filter(([key]) =>
                key !== attributeId && this.visibleAttributeIds.includes(key)
            );
            const compatible = matches.filter(variant => otherSelections.every(([key, option]) =>
                matchesValue(variant, key, option)
            ));
    
            return compatible.find(variant => variant.id === this.selectedVariantId && variant.stock_quantity > 0) ??
                compatible.find(variant => variant.stock_quantity > 0) ??
                compatible[0] ??
                matches.find(variant => variant.stock_quantity > 0) ??
                matches[0];
        },
        get galleryEntries() {
            let entries = [];
            if ({{ $product->is_variant ? 'true' : 'false' }}) {
                if (this.colorOptions.length) {
                    entries = this.colorOptions.map(({ value, swatch }) => {
                        const variant = this.variantForAttribute(this.colorAttributeId, value);
                        const image = variant?.image ??
                            this.variants.find(candidate => this.variantColor(candidate) === value && candidate.image)?.image;
                        return { key: 'color:' + value, label: value, image, swatch, color: value };
                    });
                } else {
                    entries = this.variants.filter(variant => variant.image).map(variant => ({
                        key: 'variant:' + variant.id,
                        label: variant.variant_code,
                        image: variant.image,
                        variantId: variant.id,
                    }));
                }
            }
            const variantImages = new Set(entries.map(entry => entry.image));
            const photos = this.productImages.filter(image => !variantImages.has(image)).map((image, index) => ({
                key: 'photo:' + image,
                image,
                label: 'Product photo ' + (index + 1),
            }));
            return entries.concat(photos);
        },
        selectVariant(variant) {
            if (!variant) return;
            this.selectedVariantId = variant.id;
            this.selectedAttrs = Object.fromEntries(variant.attrs.map(attr => [attr.attribute_id, attr.value]));
            this.showVariantImage(variant);
        },
        showVariantImage(variant) {
            const color = this.variantColor(variant);
            const key = color ? 'color:' + color : 'variant:' + variant.id;
            const entry = this.galleryEntries.find(item => item.key === key);
            const image = entry?.image ?? variant.image ?? this.productImages[0];
    
            this.activeGalleryKey = entry?.key ?? 'photo:' + image;
            this.switchImage(image);
        },
        selectAttribute(id, value) {
            this.selectVariant(this.variantForAttribute(id, value));
        },
        selectGalleryEntry(entry) {
            if (!entry) return;
            if (entry.color !== undefined) {
                this.selectAttribute(this.colorAttributeId, entry.color);
            } else if (entry.variantId !== undefined) {
                this.selectVariant(this.variants.find(variant => variant.id === entry.variantId));
            } else {
                this.activeGalleryKey = entry.key;
                this.switchImage(entry.image);
            }
        },
        moveGallery(direction) {
            const entries = this.galleryEntries;
            const current = entries.findIndex(entry => entry.key === this.activeGalleryKey);
            const next = current < 0 ? (direction > 0 ? 0 : entries.length - 1) :
                (current + direction + entries.length) % entries.length;
            this.selectGalleryEntry(entries[next]);
        },
        variantMinPrice: {{ $variantMinPrice ?? 'null' }},
        variantMaxPrice: {{ $variantMaxPrice ?? 'null' }},
        cartItems: @js($cartItems),
        bulkTiers: @js($bulkTiersJson),
        selectedBulkTier: null,
        bulkMinPrice: {{ $bulkMinPrice ?? 'null' }},
        bulkMaxPrice: {{ $bulkMinPrice === null ? 'null' : (float) $bulkTiersJson->max('price_per_unit') }},
        addingToCart: false,
        minBulkQuantity: {{ $minBulkQty }},
        get activeVariant() {
            return this.variants.find(variant => variant.id === this.selectedVariantId) ?? null;
        },
        get showPriceRange() {
            return this.variantMinPrice !== null &&
                this.variantMaxPrice !== null &&
                this.variantMinPrice !== this.variantMaxPrice &&
                !this.activeVariant;
        },
        get showBulkPriceRange() {
            return this.bulkMinPrice !== null &&
                this.bulkMaxPrice !== null &&
                this.bulkMinPrice !== this.bulkMaxPrice &&
                !this.selectedBulkTier &&
                !this.activeVariant &&
                {{ $basePrice == 0 ? 'true' : 'false' }};
        },
        get displayPrice() {
            if (this.selectedBulkTier) return this.selectedBulkTier.price_per_unit;
            if (this.activeVariant) {
                return this.activeVariant.sale_price ?? this.activeVariant.price;
            }
            if (this.variantMinPrice !== null) return this.variantMinPrice;
            // ---------------
            // Bulk-only product: show min tier price when no base price is set
            // ---------------
            if ({{ $basePrice == 0 ? 'true' : 'false' }} && this.bulkMinPrice !== null) return this.bulkMinPrice;
            return {{ $basePrice }};
        },
        get displayOriginal() {
            if (this.activeVariant) return this.activeVariant.price;
            return {{ $baseOriginal }};
        },
        get displayStock() {
            if (this.activeVariant) return this.activeVariant.stock_quantity;
            return {{ $baseStock }};
        },
        get isOnSale() {
            if (this.selectedBulkTier || this.showPriceRange || this.showBulkPriceRange) return false;
            if ({{ $product->is_variant ? 'true' : 'false' }}) {
                return !!this.activeVariant && this.activeVariant.sale_price !== null &&
                    this.activeVariant.sale_price > 0 &&
                    this.activeVariant.sale_price < this.activeVariant.price;
            }
            return {{ $hasDiscount ? 'true' : 'false' }};
        },
        get discountPercent() {
            const original = Number(this.displayOriginal);
            const current = Number(this.displayPrice);
            if (!this.isOnSale || !Number.isFinite(original) || !Number.isFinite(current) ||
                original <= 0 || current >= original) return 0;
            return Math.round(((original - current) / original) * 100);
        },
        get canAddToCart() {
            return !this.addingToCart &&
                this.displayStock > 0 && this.displayPrice > 0 &&
                (!{{ $product->is_variant ? 'true' : 'false' }} || !!this.activeVariant) &&
                this.qty <= this.displayStock;
        },
        get isInCart() {
            return this.hasCartVariant(this.activeVariant?.id ?? null);
        },
        hasCartVariant(variantId) {
            return this.cartItems.some(item =>
                Number(item.product_id) === {{ $product->id }} &&
                (item.variant_id === null ? null : Number(item.variant_id)) === variantId
            );
        },
        get isInWishlist() {
            return !this.isInCart && this.wishlistVariantIds.includes(this.activeVariant?.id ?? null);
        },
        async toggleWishlist() {
            if (this.wishlistLoading || this.isInCart || ({{ $product->is_variant ? 'true' : 'false' }} && !this.activeVariant)) {
                return;
            }
    
            const variantId = this.activeVariant?.id ?? null;
            this.wishlistLoading = true;
            try {
                const response = await fetch('{{ route('client.wishlist.toggle', $product->id) }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ variant_id: variantId })
                });
                if (response.status === 401) {
                    window.location.href = '{{ route('login') }}';
                    return;
                }
    
                const data = await response.json();
                if (!response.ok) throw new Error(data.message);
    
                this.wishlistVariantIds = this.wishlistVariantIds.filter(id => id !== variantId);
                if (data.status === 'added' && !this.hasCartVariant(variantId)) {
                    this.wishlistVariantIds = this.wishlistVariantIds.filter(id => id !== null);
                    this.wishlistVariantIds.push(variantId);
                }
            } catch (error) {
                alert(error.message || 'Could not update your wishlist. Please try again.');
            } finally {
                this.wishlistLoading = false;
            }
        },
        // ---------------
        // Order on WhatsApp - number comes from Admin > Settings > Contact.
        // Name and URL are JSON-encoded so quotes, apostrophes or backticks
        // in a product name can never break the message.
        // ---------------
        waNumber: @js($site['whatsapp'] ?? null),
        waProductName: @js($product->name),
        waProductUrl: @js(route('frontend.products.show', $product->slug)),
        get waVariantLabel() {
            const v = this.activeVariant;
            if (!v) return '';
            const attrs = (v.attrs || []).map(a => a.value).filter(Boolean).join(' / ');
            return attrs || v.variant_code || '';
        },
        get whatsappUrl() {
            if (!this.waNumber) return '#';
            const variant = this.activeVariant;
            const link = variant ?
                this.waProductUrl + '?variant=' + variant.id :
                this.waProductUrl;
            const label = this.waVariantLabel;
            const lines = [
                'Hi, I would like to order:',
                '',
                '*' + this.waProductName + '*' + (label ? ' (' + label + ')' : ''),
                'Quantity: ' + this.qty,
                'Price: ' + this.fmtPrice(this.displayPrice) + ' each',
                'Total: ' + this.fmtPrice(this.displayPrice * this.qty),
                '',
                'Link: ' + link,
            ];
            return 'https://wa.me/' + this.waNumber + '?text=' + encodeURIComponent(lines.join('\n'));
        },
        currencyRate: {{ $currencyRate }},
        currencySymbol: '{{ $currencySymbol }}',
        currencyCode: '{{ $activeCurrency }}',
        fmtPrice(val) {
            const converted = parseFloat(val) * this.currencyRate;
            const decimals = this.currencyCode === 'KES' ? 0 : 2;
            return this.currencySymbol + ' ' + converted.toLocaleString('en-KE', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            });
        },
        // ---------------
        // Auto-select the bulk tier that matches the current qty
        // ---------------
        autoSelectBulkTier() {
            const n = this.qty;
            const exact = this.bulkTiers.find(t =>
                n >= t.min_quantity && (t.max_quantity === null || n <= t.max_quantity)
            );
            if (exact) { this.selectedBulkTier = exact; return; }
            // Between tiers - pick the highest whose min is still <= n
            const sorted = [...this.bulkTiers].sort((a, b) => b.min_quantity - a.min_quantity);
            this.selectedBulkTier = sorted.find(t => n >= t.min_quantity) ?? null;
        },
        // ---------------
        // Clamp qty to valid bounds and auto-select bulk tier when applicable
        // ---------------
        setQtyFromInput(val) {
            let n = parseInt(val) || 1;
            if (this.bulkTiers.length) {
                const minQ = Math.min(...this.bulkTiers.map(t => t.min_quantity));
                const openEnded = this.bulkTiers.some(t => t.max_quantity === null);
                const maxQ = openEnded ? Infinity : Math.max(...this.bulkTiers.map(t => t.max_quantity));
                n = Math.max(minQ, maxQ === Infinity ? n : Math.min(n, maxQ));
            } else {
                const maxStock = this.displayStock > 0 ? this.displayStock : 99999;
                n = Math.max(1, Math.min(n, maxStock));
            }
            this.qty = n;
            if (this.bulkTiers.length) this.autoSelectBulkTier();
        },
        incQty() { this.setQtyFromInput(this.qty + 1);
            this.syncCartQty(); },
        decQty() { this.setQtyFromInput(this.qty - 1);
            this.syncCartQty(); },
    
        // When the item is already in the cart, pushing the stepper
        // updates the cart quantity and totals automatically.
        syncCartTimer: null,
        syncCartQty() {
            if (!this.isInCart) return;
            clearTimeout(this.syncCartTimer);
            this.syncCartTimer = setTimeout(() => { this.sendCartQuantity(); }, 350);
        },
        async sendCartQuantity() {
            try {
                const response = await fetch('{{ route('frontend.cart.add') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        product_id: {{ $product->id }},
                        variant_id: this.activeVariant ? this.activeVariant.id : null,
                        quantity: this.qty,
                        set_quantity: true
                    })
                });
                const data = await response.json();
                if (data.success) this.updateCartCount(data.count);
            } catch (e) {}
        },
        async addToCart() {
            if (!this.canAddToCart) return;
    
            const item = {
                product_id: {{ $product->id }},
                variant_id: this.activeVariant ? this.activeVariant.id : null
            };
    
            this.addingToCart = true;
            try {
                const response = await fetch('{{ route('frontend.cart.add') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        ...item,
                        quantity: this.qty,
                        ...(this.selectedBulkTier ? {
                            bulk_tier_id: this.selectedBulkTier.id,
                        } : {})
                    })
                });
    
                const data = await response.json();
                if (data.success) {
                    if (!this.cartItems.some(entry => entry.product_id == item.product_id && entry.variant_id == item.variant_id)) {
                        this.cartItems.push(item);
                    }
                    this.wishlistVariantIds = this.wishlistVariantIds.filter(id => id !== item.variant_id && id !== null);
                    this.updateCartCount(data.count);
                } else {
                    alert(data.message || 'Could not add to cart. Please try again.');
                }
            } catch (error) {
                console.error('Add to cart error:', error);
                alert('An error occurred. Please try again.');
            } finally {
                this.addingToCart = false;
            }
        },
        updateCartCount(newCount) {
            if (typeof window.updateCartBadges === 'function') {
                window.updateCartBadges(parseInt(newCount, 10) || 0);
            } else {
                window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: newCount } }));
            }
        }
    }" x-init="preselectVariant()">

        <div class="mx-auto max-w-[1440px] px-4 py-8 lg:px-7 xl:px-10">

            {{-- Breadcrumb --}}
            <div class="mb-6 flex flex-wrap items-center gap-2 text-[11px] text-muted">
                <a href="{{ route('frontend.home') }}" class="transition hover:text-primary">Home</a>
                <i class="fas fa-chevron-right text-[8px]"></i>
                <a href="{{ route('frontend.products') }}" class="transition hover:text-primary">Products</a>
                @if ($product->category)
                    <i class="fas fa-chevron-right text-[8px]"></i>
                    <a href="{{ route('frontend.products', ['category_id' => $product->category_id]) }}"
                        class="transition hover:text-primary">{{ $product->category->name }}</a>
                @endif
            </div>

            {{-- Hero: gallery left, details right --}}
            <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-2 xl:gap-12">

                {{-- Gallery --}}
                <div class="flex min-w-0 flex-col gap-3 lg:flex-row lg:items-start">
                    <div class="relative flex aspect-square min-w-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-white lg:flex-1">
                        <img src="{{ $initialImage }}" :src="activeImage"
                            alt="{{ ($seoMetadata['alt_url'] ?? null) === $initialImage ? $seoMetadata['alt'] : $product->name }}"
                            @if (!empty($seoMetadata['alt_url'])) :alt="activeImage === @js($seoMetadata['alt_url']) ? @js($seoMetadata['alt']) : @js($product->name)" @endif
                            width="800" height="800" loading="eager" fetchpriority="high" decoding="async"
                            class="h-full w-full object-contain p-4 transition-opacity duration-200">
                        @if ($isFlashSale)
                            <div
                                class="absolute left-0 top-0 flex items-center gap-1 bg-red-500 px-3 py-1 text-[11px] font-extrabold text-white">
                                <i class="fas fa-bolt"></i> FLASH {{ $flashDiscount }}% OFF
                            </div>
                        @else
                            <div x-show="discountPercent > 0" x-cloak
                                class="absolute left-0 top-0 bg-primary px-3 py-1 text-[11px] font-extrabold text-white"
                                x-text="'-' + discountPercent + '%' "></div>
                        @endif
                        @if ($product->label && !$isFlashSale)
                            <span class="absolute right-0 top-0 px-3 py-1 text-[10px] font-bold text-white"
                                style="background-color: {{ $product->label->color_code ?? '#6b7280' }}">{{ $product->label->name }}</span>
                        @endif
                        {{-- Wishlist + share: icon buttons on the image, left side --}}
                        <div class="absolute left-3 top-12 z-10 flex flex-col gap-2">
                            <button type="button" x-show="!isInCart" x-cloak @click="toggleWishlist()"
                                :disabled="wishlistLoading || ({{ $product->is_variant ? 'true' : 'false' }} && !activeVariant)"
                                :aria-pressed="isInWishlist"
                                :aria-label="isInWishlist ? 'Saved to wishlist' : 'Add to wishlist'"
                                :title="isInWishlist ? 'Saved to wishlist' : 'Add to wishlist'"
                                :class="isInWishlist ? 'text-red-500' : 'text-muted hover:text-red-500'"
                                class="grid h-10 w-10 place-items-center rounded-full border border-border bg-white/95 shadow-sm transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary disabled:opacity-60">
                                <i :class="isInWishlist ? 'fas fa-heart' : 'far fa-heart'" aria-hidden="true"></i>
                            </button>
                            <button type="button" aria-label="Share this product" title="Share"
                                class="grid h-10 w-10 place-items-center rounded-full border border-border bg-white/95 text-muted shadow-sm transition hover:text-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary"
                                @click="navigator.share ? navigator.share({ title: @js($product->name), url: window.location.href }) : navigator.clipboard?.writeText(window.location.href)">
                                <i class="fas fa-share-alt" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div x-show="galleryEntries.length > 1 || galleryEntries[0]?.color !== undefined" x-cloak
                        class="flex min-w-0 items-center justify-center gap-2 lg:order-first lg:w-16 lg:shrink-0 lg:flex-col">
                        <button type="button" aria-label="Previous image" x-show="galleryEntries.length > 1"
                            @click="moveGallery(-1)" class="grid h-8 w-8 shrink-0 place-items-center rounded-full border border-border bg-white text-muted hover:text-text lg:rotate-90">
                            <i class="fas fa-chevron-left" aria-hidden="true"></i>
                        </button>
                        <div
                            class="flex min-w-0 gap-2 overflow-x-auto p-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden lg:max-h-[min(55vw,28rem)] lg:flex-col lg:overflow-y-auto">
                            <template x-for="entry in galleryEntries" :key="entry.key">
                                <button type="button" @click="selectGalleryEntry(entry)" :title="entry.label"
                                    :aria-label="entry.color !== undefined ? 'Choose color: ' + entry.label : entry.label"
                                    :aria-pressed="activeGalleryKey === entry.key"
                                    class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-white transition"
                                    :class="activeGalleryKey === entry.key ? 'border-primary' :
                                        'border-border hover:border-text'">
                                    <template x-if="entry.image">
                                        <img :src="entry.image" alt="" loading="lazy"
                                            class="h-full w-full object-contain p-1">
                                    </template>
                                    <template x-if="!entry.image && entry.swatch">
                                        <span :style="{ backgroundColor: entry.swatch }"
                                            class="h-7 w-7 rounded-full border border-black/10"></span>
                                    </template>
                                    <template x-if="!entry.image && !entry.swatch">
                                        <span x-text="entry.label"
                                            class="break-words px-1 text-center text-[9px] leading-tight text-text"></span>
                                    </template>
                                </button>
                            </template>
                        </div>
                        <button type="button" aria-label="Next image" x-show="galleryEntries.length > 1"
                            @click="moveGallery(1)" class="grid h-8 w-8 shrink-0 place-items-center rounded-full border border-border bg-white text-muted hover:text-text lg:rotate-90">
                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                {{-- Details --}}
                <div class="flex min-w-0 flex-col gap-4">

                    <div class="rounded-lg border border-border bg-white p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            @if ($product->brand)
                                <span
                                    class="text-sm font-bold uppercase tracking-wide text-text">{{ $product->brand->name }}</span>
                            @else
                                <span></span>
                            @endif
                            @if ($reviewCount > 0)
                                <span class="flex items-center gap-1 text-xs text-muted"
                                    aria-label="Rated {{ number_format($avgRating, 1) }} out of 5 from {{ $reviewCount }} reviews">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <i class="fas fa-star text-[11px] {{ $i <= round($avgRating) ? 'text-yellow-400' : 'text-gray-200' }}"
                                            aria-hidden="true"></i>
                                    @endfor
                                    <span class="ml-1" aria-hidden="true">{{ number_format($avgRating, 1) }}
                                        ({{ $reviewCount }})</span>
                                </span>
                            @endif
                        </div>
                        <h1 class="mt-2 text-2xl font-extrabold leading-snug text-primary sm:text-3xl">{{ $product->name }}</h1>
                        @include('frontend.products.partials.short-description', [
                            'class' => 'mt-2 text-sm text-muted',
                        ])

                        {{-- Price --}}
                        <div class="mt-5 border-t border-border pt-5">
                            <div class="flex flex-wrap items-baseline gap-2">
                                <span class="text-3xl font-extrabold text-text"
                                    x-text="displayPrice > 0 ? fmtPrice(displayPrice) : 'Price coming soon'">
                                    @if (($variantMinPrice ?? $basePrice) > 0)
                                        @price($variantMinPrice ?? $basePrice)
                                    @else
                                        Price coming soon
                                    @endif
                                </span>
                                @if ($product->is_variant && $variantMinPrice !== null && $variantMinPrice != $variantMaxPrice)
                                    <span class="text-xl text-muted" x-show="showPriceRange">-</span>
                                    <span class="text-3xl font-extrabold text-text" x-show="showPriceRange"
                                        x-text="fmtPrice(variantMaxPrice)">@price($variantMaxPrice)</span>
                                @endif
                                @if ($bulkMinPrice !== null && $basePrice == 0 && $bulkTiersJson->count() > 1)
                                    <span class="text-xl text-muted" x-show="showBulkPriceRange">-</span>
                                    <span class="text-3xl font-extrabold text-text" x-show="showBulkPriceRange"
                                        x-text="fmtPrice(bulkMaxPrice)">@price($bulkTiersJson->max('price_per_unit'))</span>
                                @endif
                                <span class="text-sm text-muted line-through"
                                    x-show="(isOnSale || selectedBulkTier) && !showPriceRange && !showBulkPriceRange"
                                    x-text="fmtPrice(displayOriginal)"></span>
                                <span class="bg-primary px-2 py-0.5 text-[11px] font-bold text-white"
                                    x-show="discountPercent > 0" x-cloak x-text="'Save ' + discountPercent + '%' "></span>
                            </div>
                            @if ($product->is_variant && $variantMinPrice !== null)
                                <p class="mt-1 text-[11px] text-muted" x-show="showPriceRange">Select options to see the exact
                                    price</p>
                            @endif
                            @if ($bulkMinPrice !== null && $basePrice == 0)
                                <p class="mt-1 text-[11px] text-primary" x-show="showBulkPriceRange">Select a bulk tier
                                    for the exact unit price</p>
                            @endif
                        </div>
                    </div>

                    @if ($isFlashSale)
                        <div class="flex items-center gap-3 border border-red-200 bg-red-50 px-4 py-3"
                            x-data="{ endsAt: {{ $flashEndsAt }}, t: '00:00:00', tick() { const diff = Math.max(0, Math.floor((this.endsAt - Date.now()) / 1000)); const h = String(Math.floor(diff / 3600)).padStart(2, '0'); const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0'); const s = String(diff % 60).padStart(2, '0');
                                    this.t = h + ':' + m + ':' + s; } }" x-init="tick();
                                    setInterval(() => tick(), 1000)">
                            <i class="fas fa-bolt text-base text-red-500"></i>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wide text-red-600">Flash sale ends in</p>
                                <p class="font-mono text-lg font-extrabold text-red-700" x-text="t"></p>
                            </div>
                        </div>
                    @endif

                    {{-- Show selectable attributes separately and fixed specs together. --}}
                    @if ($product->is_variant && count($attrGroups))
                        @foreach ($selectableAttributes as $attrId => $attribute)
                            @php
                                ['name' => $attributeName, 'isColor' => $isColor, 'options' => $options] = $attribute;
                            @endphp
                            <div class="rounded-lg border border-border bg-white p-5 sm:p-6">
                                <p class="mb-3 text-sm text-text">
                                    {{ $isColor ? 'Choose' : 'Select' }} {{ $attributeName }}<span
                                        x-show="selectedAttrs['{{ $attrId }}']">: <span class="font-bold"
                                            x-text="selectedAttrs['{{ $attrId }}']"></span></span>
                                </p>
                                <div class="flex flex-wrap gap-3">
                                    @foreach ($options as $val)
                                        @php $swatch = $isColor ? $swatchColor($val) : null; @endphp
                                        @if ($swatch)
                                            <button type="button" title="{{ $val }}"
                                                aria-label="{{ $val }}"
                                                @click="selectAttribute(@js($attrId), @js($val))"
                                                :aria-pressed="selectedAttrs['{{ $attrId }}'] === @js($val)"
                                                class="flex h-11 w-11 items-center justify-center rounded-full border-2 border-transparent p-[3px] transition hover:border-text/40"
                                                :class="{ '!border-primary': selectedAttrs['{{ $attrId }}'] ===
                                                        @js($val) }">
                                                <span class="block h-full w-full rounded-full border border-black/10"
                                                    style="background-color: {{ $swatch }}"></span>
                                            </button>
                                        @else
                                            <button type="button"
                                                @click="selectAttribute(@js($attrId), @js($val))"
                                                :aria-pressed="selectedAttrs['{{ $attrId }}'] === @js($val)"
                                                class="min-w-[8rem] rounded-[8px] border bg-gray-100 px-6 py-3 text-sm text-text transition hover:border-text"
                                                :class="selectedAttrs['{{ $attrId }}'] ===
                                                    @js($val) ?
                                                    'border-primary ring-1 ring-primary' : 'border-gray-300'">
                                                {{ $val }}
                                            </button>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        @if ($fixedAttributes->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-2 rounded-lg border border-border bg-white p-5 sm:p-6">
                                @foreach ($fixedAttributes as $attribute)
                                    <span
                                        class="inline-flex items-baseline gap-1 rounded-lg border border-gray-300 px-3 py-2 text-xs text-text">
                                        {{ $attribute['name'] }}:
                                        <strong class="font-semibold">{{ $attribute['options']->first() }}</strong>
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    @elseif ($product->is_variant && $product->variants->count() === 1)
                        <div class="flex rounded-lg border border-border bg-white p-5 sm:p-6">
                            <span
                                class="inline-flex items-baseline gap-1 rounded-lg border border-gray-300 px-3 py-2 text-xs text-text">
                                Option: <strong
                                    class="font-semibold">{{ $product->variants->first()->variant_code }}</strong>
                            </span>
                        </div>
                    @elseif ($product->is_variant && $product->variants->count() > 1)
                        <div class="rounded-lg border border-border bg-white p-5 sm:p-6">
                            <p class="mb-3 text-sm text-text">
                                Select Option<span x-show="activeVariant">- <span class="font-bold"
                                        x-text="activeVariant ? activeVariant.variant_code : ''"></span></span>
                            </p>
                            <div class="flex flex-wrap gap-3">
                                @foreach ($product->variants as $variant)
                                    <button type="button"
                                        @click="selectVariant(variants.find(variant => variant.id === {{ $variant->id }}))"
                                        class="min-w-[8rem] rounded-[8px] border bg-gray-100 px-6 py-3 text-sm text-text transition hover:border-text"
                                        :class="activeVariant && activeVariant.id === {{ $variant->id }} ?
                                            'border-primary ring-1 ring-primary' : 'border-gray-300'">
                                        {{ $variant->variant_code }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Bulk tiers --}}
                    @if ($bulkTiersJson->isNotEmpty())
                        <div class="rounded-lg border border-border bg-white p-5 sm:p-6">
                            <p class="mb-2 text-xs font-bold text-text">Bulk pricing - select a tier</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($bulkTiersJson as $tier)
                                    <button type="button"
                                        @click="selectedBulkTier = (selectedBulkTier && selectedBulkTier.id === {{ $tier['id'] }}) ? null : @js($tier); qty = selectedBulkTier ? selectedBulkTier.min_quantity : {{ $minBulkQty }}"
                                        :class="{ 'is-selected': selectedBulkTier && selectedBulkTier.id ===
                                                {{ $tier['id'] }} }"
                                        class="option-pill whitespace-nowrap px-3 py-2 text-[11px] font-semibold text-text transition">
                                        {{ $tier['min_quantity'] }}{{ $tier['max_quantity'] ? '-' . $tier['max_quantity'] : '+' }}
                                        units -
                                        @price($tier['price_per_unit'])/unit{{ $tier['label'] ? ' (' . $tier['label'] . ')' : '' }}
                                    </button>
                                @endforeach
                            </div>
                            <p x-show="selectedBulkTier" class="mt-1.5 text-[11px] font-medium text-primary">
                                Tier applied - <button type="button"
                                    @click="selectedBulkTier = null; qty = minBulkQuantity"
                                    class="underline hover:no-underline">clear</button>
                            </p>
                        </div>
                    @endif

                    <div class="space-y-5 rounded-lg border border-border bg-white p-5 sm:p-6">
                        {{-- Quantity + total --}}
                        <div x-show="displayPrice > 0 && displayStock > 0" class="flex items-center justify-between gap-4">
                            <div>
                                <p class="mb-2 text-xs font-bold text-text">Quantity</p>
                                <div class="flex items-center border border-text">
                                    <button type="button" @click="decQty"
                                        class="flex h-10 w-10 items-center justify-center transition hover:bg-primary-light"
                                        aria-label="Decrease quantity"><i class="fas fa-minus text-xs"></i></button>
                                    <input type="number" :value="qty"
                                        @change="setQtyFromInput($event.target.value)"
                                        @keydown.enter.prevent="setQtyFromInput($event.target.value); $event.target.blur()"
                                        min="1"
                                        class="w-14 border-0 bg-transparent text-center text-sm font-bold text-text outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                                    <button type="button" @click="incQty"
                                        class="flex h-10 w-10 items-center justify-center transition hover:bg-primary-light"
                                        aria-label="Increase quantity"><i class="fas fa-plus text-xs"></i></button>
                                </div>
                                @if ($bulkTiersJson->isNotEmpty())
                                    <template x-if="minBulkQuantity > displayStock && displayStock > 0">
                                        <p class="mt-1.5 max-w-[200px] text-[10px] text-red-500">Min {{ $minBulkQty }}
                                            exceeds stock ({{ $baseStock }})</p>
                                    </template>
                                @endif
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-muted" x-text="qty + ' pc' + (qty > 1 ? 's' : '')"></p>
                                <p class="text-lg font-extrabold text-text" x-text="fmtPrice(displayPrice * qty)"></p>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="flex flex-col gap-3">
                            <template x-if="displayPrice > 0 && !isInCart">
                                <button type="button" @click="addToCart" :disabled="!canAddToCart"
                                    :class="canAddToCart ? 'bg-primary text-white hover:bg-primary-dark' :
                                        'cursor-not-allowed bg-gray-400 text-white opacity-70'"
                                    class="flex w-full items-center justify-center gap-2 rounded-full py-3.5 text-sm font-bold text-white transition">
                                    <i class="fas fa-spinner fa-spin" x-show="addingToCart"></i>
                                    <span
                                        x-text="addingToCart ? 'Adding...' : (displayStock <= 0 ? 'Out of stock' : (({{ $product->is_variant ? 'true' : 'false' }} && !activeVariant) ? 'Select an option' : '+ Add to Cart'))"></span>
                                </button>
                            </template>
                            <template x-if="isInCart">
                                <a href="{{ route('frontend.cart') }}"
                                    class="flex w-full items-center justify-center gap-2 rounded-full bg-text py-3.5 text-sm font-bold text-white transition hover:bg-primary">
                                    @include('frontend.partials.cart-icon') View cart
                                </a>
                            </template>

                            {{-- Hidden when no WhatsApp number is set in Admin > Settings > Contact --}}
                            @if (!empty($site['whatsapp']))
                                <a :href="whatsappUrl" target="_blank" rel="noopener"
                                    class="flex w-full items-center justify-center gap-2 rounded-full bg-[#3EBD4E] py-3 text-sm font-bold text-white transition hover:brightness-95">
                                    <i class="fab fa-whatsapp text-base"></i> Order on WhatsApp
                                </a>
                            @endif
                        </div>

                    </div>
                </div>
            </div>

            {{-- Product description and specifications --}}
            <div class="mt-12 w-full border-b border-text">

                <button type="button" @click="open.description = !open.description" :aria-expanded="open.description"
                    aria-controls="product-description"
                    class="flex w-full items-center justify-between border-t border-text py-4 text-left text-sm font-bold text-text">
                    <span>Description</span>
                    <span class="flex h-6 w-6 items-center justify-center rounded-full border border-text"><i
                            class="fas fa-chevron-down text-[10px] transition-transform"
                            :class="open.description ? 'rotate-180' : ''"></i></span>
                </button>
                <div id="product-description" x-show="open.description" x-transition class="pb-6">
                    @if ($product->detailed_description)
                        <div
                            class="w-full max-w-none text-sm text-gray-700 leading-relaxed [&_img]:h-auto [&_img]:max-w-full [&_table]:w-full [&_p]:mb-3 [&_p:last-child]:mb-0 [&_h1]:text-xl [&_h1]:font-bold [&_h1]:text-gray-900 [&_h1]:mt-4 [&_h1]:mb-2 [&_h2]:text-lg [&_h2]:font-bold [&_h2]:text-gray-900 [&_h2]:mt-4 [&_h2]:mb-2 [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-gray-900 [&_h3]:mt-3 [&_h3]:mb-1 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-3 [&_ul]:space-y-1 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-3 [&_ol]:space-y-1 [&_li]:text-sm [&_strong]:font-semibold [&_b]:font-semibold [&_em]:italic [&_i]:italic [&_a]:text-primary [&_a]:underline [&_a:hover]:opacity-80 [&_blockquote]:border-l-4 [&_blockquote]:border-gray-200 [&_blockquote]:pl-4 [&_blockquote]:italic [&_blockquote]:text-gray-500 [&_blockquote]:my-3 [&_hr]:my-4 [&_hr]:border-gray-200">
                            {!! $product->detailed_description !!}
                        </div>
                    @elseif ($summaryText !== '')
                        @include('frontend.products.partials.short-description', [
                            'class' => 'text-sm text-gray-700',
                        ])
                    @elseif (empty($product->specifications))
                        <p class="text-sm text-muted italic">No description available for this product.</p>
                    @endif

                    @include('partials.product-specifications', [
                        'specifications' => $product->specifications,
                    ])
                </div>
            </div>

            @if ($schema !== [])
                <script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
            @endif

            @include('frontend.products.partials.product-videos')

            @if ($complementaryProducts->isNotEmpty())
                <section class="mt-12" aria-labelledby="complete-the-set">
                    <h2 id="complete-the-set" class="mb-5 text-2xl font-bold text-text">Complete the Set</h2>
                    @include('frontend.partials.product-rail', ['railProducts' => $complementaryProducts])
                </section>
            @endif

            {{-- Related products --}}
            @if ($relatedProductsWithMeta->isNotEmpty())
                <section class="mt-12" aria-labelledby="related-products">
                    <h2 id="related-products" class="mb-5 text-2xl font-bold text-text">
                        {{ $relatedSectionTitle ?? 'You may also like' }}
                    </h2>
                    @include('frontend.partials.product-rail', ['railProducts' => $relatedProductsWithMeta])
                </section>
            @endif
        </div>
    </div>
@endsection
