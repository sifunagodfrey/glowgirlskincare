@php
    $pLabel = ($cardCta ?? null) === 'visible' ? ($cardLabel ?? 'Buy now') : null;
    $pVariant = $cardVariant ?? null;
    $pVariantLabel = $pVariant?->storefront_variant_label;

    $pPreorder = is_array($product)
        ? (bool) ($product['is_backorder'] ?? false)
        : (bool) $product->is_backorder;

    if ($pPreorder) {
        $pLabel = 'Order Now';
    }

    if (is_array($product)) {
        $pSlug = $product['slug'] ?? '';
        $pName = $product['name'] ?? '';
        $pThumb = $product['thumbnail'] ?? null;
        $pIsVariant = (bool) ($product['is_variant'] ?? false);
        $pSelling = isset($product['selling']) ? (float) $product['selling'] : null;
        $pStrike = isset($product['strike']) && $product['strike'] ? (float) $product['strike'] : null;
        $pInStock = $product['in_stock'] ?? true;
        $pMinSell = $pSelling;
        $pMaxSell = $pSelling;
    } else {
        $pSlug = $product->slug;
        $pName = $product->name;
        $pThumb = $product->thumbnail;
        $pIsVariant =
            (bool) $product->is_variant && $product->relationLoaded('variants') && $product->variants->isNotEmpty();

        if ($pVariant) {
            $regular = (float) $pVariant->price;
            $sale = (float) $pVariant->sale_price;
            $pStrike = $sale > 0 && $sale < $regular ? $regular : null;
            $pSelling = $pStrike ? $sale : $regular;
            $pMinSell = $pMaxSell = $pSelling;
            $pInStock = $pVariant->stock_quantity === null || $pVariant->stock_quantity > 0;
        } elseif ($pIsVariant) {
            $pricedVariants = $product->variants->map(function ($v) {
                $original = (float) $v->price;
                $sale = (float) ($v->sale_price ?? 0);
                return [
                    'selling' => $sale > 0 && $sale < $original ? $sale : $original,
                    'original' => $original,
                ];
            });
            $pricedVariants = $pricedVariants->filter(fn ($option) => $option['selling'] > 0);
            $pMinSell = $pricedVariants->min('selling');
            $pMaxSell = $pricedVariants->max('selling');
            $pSelling = $pMinSell;
            $lowestPriceVariant = $pricedVariants->firstWhere('selling', $pMinSell);
            $pStrike = $lowestPriceVariant && $lowestPriceVariant['original'] > $pMinSell
                ? $lowestPriceVariant['original'] : null;
            $pInStock = $product->variants->contains(fn ($v) => $v->stock_quantity === null)
                || $product->variants->sum('stock_quantity') > 0;
        } else {
            $pSelling = $product->sale_price > 0 && $product->sale_price < $product->price
                ? (float) $product->sale_price : (float) ($product->price ?? 0);
            $pStrike = $product->sale_price && $product->price > $product->sale_price ? (float) $product->price : null;
            $pMinSell = $pSelling;
            $pMaxSell = $pSelling;
            $pInStock = $product->stock_quantity === null || $product->stock_quantity > 0;
        }
    }

    $pDiscount =
        $pStrike && $pSelling && $pStrike > $pSelling ? round((($pStrike - $pSelling) / $pStrike) * 100) : null;

    $pImage = $pVariant?->storefront_image_url ?? ($pThumb
        ? asset(
            str_starts_with($pThumb, 'uploads/') || str_starts_with($pThumb, 'storage/')
                ? $pThumb
                : 'uploads/products/images/' . $pThumb,
        )
        : null);

    $pUrl = route('frontend.products.show', $pVariant
        ? ['slug' => $pSlug, 'variant' => $pVariant->id]
        : ['slug' => $pSlug]);
@endphp

<a href="{{ $pUrl }}"
    class="group relative flex h-full min-w-0 flex-col overflow-hidden rounded-lg border border-border bg-white text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary">
    <span class="absolute left-2 top-2 z-10 flex flex-col items-start gap-1">
        @if ($pDiscount)
            <span class="rounded bg-primary px-2 py-1 text-[10px] font-bold text-text">Save {{ $pDiscount }}%</span>
        @endif
        @if ($pPreorder)
            <span class="rounded bg-text px-2 py-1 text-[10px] font-bold text-white">Preorder</span>
        @elseif (!$pInStock && $pSelling > 0)
            <span class="rounded bg-text px-2 py-1 text-[10px] font-bold text-white">Sold out</span>
        @endif
    </span>

    <span class="flex aspect-square w-full items-center justify-center overflow-hidden">
        @if ($pImage)
            <img src="{{ $pImage }}" alt="" loading="lazy" decoding="async"
                class="h-full w-full object-cover motion-safe:transition-transform motion-safe:duration-300 motion-safe:group-hover:scale-[1.03]">
        @else
            <i class="fas fa-box-open text-4xl text-primary/30" aria-hidden="true"></i>
        @endif
    </span>

    <span class="flex flex-1 flex-col border-t border-border p-3 sm:p-4">
        <span class="truncate text-sm font-medium leading-snug text-text" title="{{ $pName }}">{{ $pName }}</span>
        @if ($pVariantLabel)
            <span class="mt-1 block text-xs text-muted">{{ $pVariantLabel }}</span>
        @endif
        <span class="mt-1 flex flex-wrap items-baseline gap-x-2 gap-y-1 text-sm font-semibold text-primary sm:text-base">
            <span>
                @if ($pSelling <= 0)
                    Price coming soon
                @elseif ($pIsVariant && $pMinSell !== $pMaxSell)
                    @price($pMinSell) – @price($pMaxSell)
                @else
                    @price($pSelling)
                @endif
            </span>
            @if ($pStrike)
                <span class="text-xs font-normal text-muted line-through">@price($pStrike)</span>
            @endif
        </span>

        @if ($pLabel)
            <span class="mt-3 text-xs font-semibold text-text underline underline-offset-4">{{ $pLabel }}</span>
        @endif
    </span>
</a>
