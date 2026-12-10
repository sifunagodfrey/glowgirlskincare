{{-- -------------------
     Category Product Results
     Shared by the full category page and the AJAX category switch/filter.
     Renders the product rail and pagination.
------------------- --}}
@php
    $categoryRailProducts = collect($products ?? [])
        ->map(fn ($product) => is_array($product) ? ($product['model'] ?? $product) : $product)
        ->filter();
@endphp

<div id="category-products">
    @if ($categoryRailProducts->isNotEmpty())
        @include('frontend.partials.product-rail', ['railProducts' => $categoryRailProducts])
    @else
        <div class="py-16 text-center">
            <i class="fas fa-box-open mb-4 block text-4xl text-primary/25"></i>
            <p class="mb-1 text-sm font-bold text-text">No products here yet</p>
            <p class="text-xs text-muted">There are no products matching this category or selected filters.</p>
            <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                <button type="button" onclick="if(window.history.length > 1){window.history.back()}else{window.location.href='{{ url('/categories') }}'}" class="rounded-lg border border-border px-5 py-2.5 text-sm font-semibold text-text hover:bg-gray-50">Go Back</button>
                <a href="{{ url('/products') }}" class="rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white hover:opacity-90">View All Products</a>
                @if(request()->has('filters'))
                    <a href="{{ url()->current() }}" class="text-sm text-primary underline">Clear Filters</a>
                @endif
            </div>
        </div>
    @endif

    @if ($productsPaginator->hasPages())
        <div class="flex items-center justify-center pt-8">
            {{ $productsPaginator->links() }}
        </div>
    @endif
</div>
