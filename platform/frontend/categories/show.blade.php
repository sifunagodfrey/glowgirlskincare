{{-- -------------------
     Category Page
     Centred category title, scrollable parent categories, an optional
     left sub-category list (only when sub-categories with products
     exist), and a product rail with AJAX sorting.
------------------- --}}
@extends('frontend.layouts.app')

@section('title', isset($publishedSeo->meta_title) ? e($publishedSeo->meta_title) : $category['name'] . ' in Kenya | Shop Online at Glowgirl Skincare')
@section('meta_description', isset($publishedSeo->meta_description) ? e($publishedSeo->meta_description) :
    $seo['description'])
@section('og_title', isset($publishedSeo->meta_title) ? e($publishedSeo->meta_title) : $category['name'] . ' in Kenya | Shop Online at Glowgirl Skincare')
@section('og_description', isset($publishedSeo->meta_description) ? e($publishedSeo->meta_description) :
    $seo['description'])
@section('og_image', $seo['image'])

@section('content')
    @include('frontend.partials.filter-sidebar-style')

    <style>
        .cat-rail-item {
            width: auto;
        }

        /* Filter and sort labels should match the header's readable navigation scale. */
        .category-controls aside label,
        .category-controls aside summary,
        .category-controls aside button,
        .category-controls aside a,
        .category-controls aside h3,
        .category-controls select,
        .category-controls .mobile-filter-controls label {
            font-size: 0.875rem;
        }

        .category-controls aside {
            width: 16rem;
        }

        .category-controls .price-choice:has(input:checked) {
            color: var(--primary-color, #5143a6);
        }

        .category-controls .price-choice input:checked {
            accent-color: var(--primary-color, #5143a6);
        }

        .category-controls .price-choice {
            font-weight: 400 !important;
            cursor: pointer;
        }

        .category-controls aside label,
        .category-controls .mobile-filter-controls label {
            font-weight: 400;
        }

        .category-controls .catalog-option:has(input:checked) {
            color: var(--primary-color, #5143a6);
        }

        .category-controls .catalog-option input:checked {
            accent-color: var(--primary-color, #5143a6);
        }

        @media (max-width: 767px) {
            .category-controls aside {
                width: auto;
            }
        }
    </style>


    <div x-data="categoryBrowser({
        base: '{{ url('/categories') }}',
        current: '{{ $slug }}',
        hasSub: {{ $hasSubcategories ? 'true' : 'false' }}
    })">

        @include('frontend.partials.page-title', [
            'title' => $category['name'],
            'image' => $category['banner_image'] ?? null,
            'assetName' => 'glowgirl-title-shop.webp',
            'alpineTitle' => 'title',
        ])

        <div class="category-controls relative mx-auto max-w-[1440px] px-4 py-5 sm:px-6 lg:px-7 xl:px-10">

            {{-- -------------------
                 Top scrollable parent categories
            ------------------- --}}
            @if (!empty($topCategories))
                <div class="relative mb-6" x-data="productRail()">
                    <button @click="prev()" aria-label="Scroll left"
                        class="absolute -left-3 top-1/2 z-10 hidden h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full bg-white text-text shadow transition hover:text-primary md:flex">
                        <i class="fas fa-chevron-left text-xs"></i>
                    </button>

                    <div x-ref="track" class="no-scrollbar overflow-x-auto">
                        <div class="flex gap-2 pb-1">
                            @foreach ($topCategories as $top)
                                <button type="button"
                                    @click="open('{{ $top['slug'] }}', '{{ addslashes($top['label']) }}')"
                                    class="cat-rail-item group flex flex-shrink-0 flex-col items-center transition"
                                    data-top-slug="{{ $top['slug'] }}">
                                    <span
                                        class="product-tile relative flex h-20 w-20 items-center justify-center overflow-hidden md:h-24 md:w-24">
                                        @if ($top['image'])
                                            <img src="{{ $top['image'] }}" alt="{{ $top['label'] }}" loading="lazy"
                                                onerror="this.replaceWith(Object.assign(document.createElement('span'),{className:'text-2xl font-extrabold text-primary/30',textContent:'{{ $top['initial'] }}'}));"
                                                class="h-full w-full object-contain p-2">
                                        @else
                                            <span
                                                class="text-2xl font-extrabold text-primary/30">{{ $top['initial'] }}</span>
                                        @endif
                                    </span>
                                    <span
                                        class="mt-2 whitespace-nowrap border-b-2 pb-0.5 text-center text-[11px] md:text-xs"
                                        :class="current === '{{ $top['slug'] }}' ? 'border-text font-bold text-text' :
                                            'border-transparent font-medium text-muted group-hover:text-text'">{{ $top['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <button @click="next()" aria-label="Scroll right"
                        class="absolute -right-3 top-1/2 z-10 hidden h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full bg-white text-text shadow transition hover:text-primary md:flex">
                        <i class="fas fa-chevron-right text-xs"></i>
                    </button>
                </div>
            @endif

            {{-- -------------------
                 Body: optional sub-category list + products
            ------------------- --}}
        {{-- @include('frontend.products.partials.purpose-filters', ['purposeAction' => route('frontend.categories.show', $slug)]) --}}
            {{-- Mobile filter controls --}}
            @if (true)
                <div class="mobile-filter-controls md:hidden w-full mb-4">
                    <details class="border border-border rounded-lg p-3">
                        <summary class="font-semibold">Filter products</summary>
                        <form method="GET" action="{{ route('frontend.categories.show', $slug) }}"
                            class="pt-3 space-y-3">
                @foreach ($selectedPurposes as $purposeSlug)
                    <input type="hidden" name="purpose[]" value="{{ $purposeSlug }}">
                @endforeach
                            @if (request('sort'))
                                <input type="hidden" name="sort" value="{{ request('sort') }}">
                            @endif
                            <fieldset class="space-y-2">
                                <legend class="font-semibold text-sm mb-2">Price (KSh)</legend>
                                @foreach (['0-5000' => 'Under KSh 5,000', '5000-20000' => 'KSh 5,000–20,000', '20000-50000' => 'KSh 20,000–50,000', '50000-100000' => 'KSh 50,000–100,000', '100000+' => 'Over KSh 100,000'] as $range => $label)
                                    <label
                                        class="price-choice flex items-center gap-2 text-sm {{ request('price_range') === $range ? 'text-primary' : 'text-gray-700' }}"><input
                                            type="radio" name="price_range" value="{{ $range }}"
                                            class="accent-primary" onchange="this.form.submit()"
                                            {{ request('price_range') === $range ? 'checked' : '' }}>
                                        {{ $label }}</label>
                                @endforeach
                            </fieldset>
                            @foreach ($availableFilters as $filter)
                                <fieldset>
                                    <legend class="font-semibold text-sm mb-2">{{ $filter['name'] }}</legend>
                                    <div class="flex flex-wrap gap-3">
                                        @foreach ($filter['options'] as $option)
                                            <label class="catalog-option text-sm cursor-pointer"><input type="checkbox"
                                                    name="filters[{{ $filter['id'] }}][]" value="{{ $option['value'] }}"
                                                    class="accent-primary" onchange="this.form.submit()"
                                                    {{ in_array($option['value'], (array) ($selectedCatalogFilters[$filter['id']] ?? [])) ? 'checked' : '' }}>
                                                {{ $option['value'] }} ({{ $option['count'] }})</label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endforeach
                            <div class="pt-2"><a class="text-sm text-primary hover:underline"
                                    href="{{ route('frontend.categories.show', $slug) }}">Clear filters</a></div>
                        </form>
                    </details>
                </div>
            @endif


            <div class="flex gap-6">

                {{-- Left sub-category list: only when sub-categories exist --}}
                @if (true)
                    <aside class="glowgirl-filter-sidebar hidden w-64 flex-shrink-0 md:block">
                        <div class="sticky top-24">
                            <div class="glowgirl-filter-header flex items-center justify-between gap-2">
                                <h2 class="glowgirl-filter-title"><svg xmlns="http://www.w3.org/2000/svg" width="20"
                                        height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
                                        class="shrink-0">
                                        <path d="M4 5h16l-6.5 7.5V19l-3 1.5v-8L4 5Z" />
                                    </svg><span>Filters</span></h2>
                                <a href="{{ route('frontend.categories.show', $slug) }}"
                                    class="glowgirl-filter-reset text-sm text-primary hover:underline">Clear</a>
                            </div>
                            {{-- Price is always the first filter, independent of product attributes. --}}
                            <form method="GET" action="{{ route('frontend.categories.show', $slug) }}"
                                class="mb-5 rounded-xl border border-border bg-white p-4 space-y-3">
                @foreach ($selectedPurposes as $purposeSlug)
                    <input type="hidden" name="purpose[]" value="{{ $purposeSlug }}">
                @endforeach
                                @if (request('sort'))
                                    <input type="hidden" name="sort" value="{{ request('sort') }}">
                                @endif
                                @foreach ((array) request('filters', []) as $groupId => $values)
                                    @foreach ((array) $values as $value)
                                        <input type="hidden" name="filters[{{ $groupId }}][]"
                                            value="{{ $value }}">
                                    @endforeach
                                @endforeach
                                <h3 class="text-sm font-bold text-text">Price (KSh)</h3>
                                <div class="space-y-2">
                                    @foreach (['0-5000' => 'Under KSh 5,000', '5000-20000' => 'KSh 5,000–20,000', '20000-50000' => 'KSh 20,000–50,000', '50000-100000' => 'KSh 50,000–100,000', '100000+' => 'Over KSh 100,000'] as $range => $label)
                                        <label
                                            class="price-choice flex items-center gap-2 text-sm {{ request('price_range') === $range ? 'text-primary' : 'text-gray-700' }}"><input
                                                type="radio" class="accent-primary" name="price_range"
                                                value="{{ $range }}" onchange="this.form.submit()"
                                                {{ request('price_range') === $range ? 'checked' : '' }}>{{ $label }}</label>
                                    @endforeach
                                </div>
                            </form>
                            @if ($availableFilters->isNotEmpty())
                                <form method="GET" action="{{ route('frontend.categories.show', $slug) }}"
                                    class="mb-6 space-y-4" id="catalogFilters">
                @foreach ($selectedPurposes as $purposeSlug)
                    <input type="hidden" name="purpose[]" value="{{ $purposeSlug }}">
                @endforeach

                                    @if (request('sort'))
                                        <input type="hidden" name="sort" value="{{ request('sort') }}">
                                    @endif
                                    @foreach (['min_price', 'max_price', 'price_range'] as $priceKey)
                                        @if (request($priceKey) !== null)
                                            <input type="hidden" name="{{ $priceKey }}"
                                                value="{{ request($priceKey) }}">
                                        @endif
                                    @endforeach
                                    @foreach ($availableFilters as $filter)
                                        <details open class="border-b border-border pb-3">
                                            <summary class="cursor-pointer font-semibold text-sm text-text mb-2">
                                                {{ $filter['name'] }}</summary>
                                            <div class="space-y-2 max-h-48 overflow-y-auto">
                                                @foreach ($filter['options'] as $option)
                                                    <label
                                                        class="catalog-option flex items-center gap-2 text-sm text-muted cursor-pointer">
                                                        <input type="checkbox" name="filters[{{ $filter['id'] }}][]"
                                                            value="{{ $option['value'] }}" class="accent-primary"
                                                            onchange="this.form.submit()"
                                                            {{ in_array($option['value'], (array) ($selectedCatalogFilters[$filter['id']] ?? [])) ? 'checked' : '' }}>
                                                        <span
                                                            class="flex-1">{{ $option['value'] }}</span><span>({{ $option['count'] }})</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </details>
                                    @endforeach
                                </form>
                            @endif
                            @if ($hasSubcategories)
                                <h3 class="mb-3 text-xs font-bold uppercase tracking-wide text-text">Browse</h3>
                                <ul class="space-y-1 border-l border-border">
                                    <li>
                                        <button type="button" @click="open('{{ $slug }}', title)"
                                            :class="current === '{{ $slug }}' ? 'border-text font-bold text-text' :
                                                'border-transparent text-muted hover:text-text'"
                                            class="-ml-px w-full border-l-2 py-1.5 pl-4 text-left text-sm transition">
                                            All {{ $category['name'] }}
                                        </button>
                                    </li>
                                    @foreach ($subcategories as $sub)
                                        <li>
                                            <button type="button"
                                                @click="open('{{ $sub['slug'] }}', '{{ addslashes($sub['label']) }}')"
                                                :class="current === '{{ $sub['slug'] }}' ?
                                                    'border-text font-bold text-text' :
                                                    'border-transparent text-muted hover:text-text'"
                                                class="-ml-px flex w-full items-center justify-between border-l-2 py-1.5 pl-4 pr-1 text-left text-sm transition">
                                                <span>{{ $sub['label'] }}</span>
                                                <span class="text-[10px] text-muted">{{ $sub['count'] }}</span>
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </aside>
                @endif

                {{-- Products column --}}
                <div class="min-w-0 flex-1">
                    {{-- Sort --}}
                    <div class="category-sort-row mb-4 flex items-center justify-end gap-2">
                        <span class="hidden text-xs text-muted sm:inline">Sort by</span>
                        <select x-model="sort" @change="load()"
                            class="rounded-full border border-border bg-white px-4 py-2 text-xs text-text outline-none focus:border-text">
                            <option value="">Relevance</option>
                            <option value="price_asc">Price: Low to High</option>
                            <option value="price_desc">Price: High to Low</option>
                            <option value="newest">Newest First</option>
                            <option value="top_rated">Top Rated</option>
                        </select>
                    </div>


                    {{-- Mobile sub-category chips --}}
                    @if ($hasSubcategories)
                        <div class="no-scrollbar mb-3 overflow-x-auto md:hidden">
                            <div class="flex gap-2">
                                <button type="button" @click="open('{{ $slug }}', title)"
                                    :class="current === '{{ $slug }}' ? 'border-text bg-text text-white' :
                                        'border-border bg-white text-text'"
                                    class="flex-shrink-0 rounded-full border px-4 py-1.5 text-xs font-semibold transition">
                                    All
                                </button>
                                @foreach ($subcategories as $sub)
                                    <button type="button"
                                        @click="open('{{ $sub['slug'] }}', '{{ addslashes($sub['label']) }}')"
                                        :class="current === '{{ $sub['slug'] }}' ? 'border-text bg-text text-white' :
                                            'border-border bg-white text-text'"
                                        class="flex-shrink-0 rounded-full border px-4 py-1.5 text-xs font-semibold transition">
                                        {{ $sub['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Loading overlay --}}
                    <div class="relative">
                        <div x-show="loading" x-cloak
                            class="absolute inset-0 z-10 flex items-start justify-center bg-white/60 pt-20">
                            <i class="fas fa-spinner fa-spin text-2xl text-primary"></i>
                        </div>

                        <div id="category-results">
                            @include('frontend.categories.partials.product-results')
                        </div>
                    </div>
                </div>
            </div>
            @if (filled($category['description'] ?? null))
                <div
                    class="prose prose-lg mx-auto mt-10 max-w-7xl overflow-x-auto border-t border-border px-1 pt-6 text-base text-text">
                    {!! app(\App\Services\AiSeo\ContentHtml::class)->clean($category['description']) !!}</div>
            @endif
        </div>
    </div>

    {{-- -------------------
         AJAX category browser
    ------------------- --}}
    @push('scripts')
        <script>
            // Fallback registration so the top-category rail arrows work even
            // if the compiled bundle predates the productRail component.
            document.addEventListener('alpine:init', function() {
                if (window.__railRegistered) return;
                window.__railRegistered = true;
                if (typeof Alpine !== 'undefined' && typeof Alpine.data === 'function') {
                    Alpine.data('productRail', function() {
                        return {
                            prev: function() {
                                this.$refs.track.scrollBy({
                                    left: -this.$refs.track.clientWidth * 0.8,
                                    behavior: 'smooth'
                                });
                            },
                            next: function() {
                                this.$refs.track.scrollBy({
                                    left: this.$refs.track.clientWidth * 0.8,
                                    behavior: 'smooth'
                                });
                            }
                        };
                    });
                }
            });

            function categoryBrowser(config) {
                return {
                    base: config.base,
                    current: config.current,
                    title: @js($category['name']),
                    sort: @js((string) request()->input('sort', '')),
                    loading: false,

                    open(slug, label) {
                        if (slug === this.current && !this.sort) {
                            // still allow re-fetch, but update label
                        }
                        if (slug !== this.current) {
                            window.location.assign(this.base + '/' + slug);
                            return;
                        }
                        this.current = slug;
                        if (label) this.title = label;
                        this.load();
                    },

                    load() {
                        this.loading = true;
                        const params = new URLSearchParams(window.location.search);
                        params.delete('page');
                        params.delete('ajax');
                        if (this.sort) params.set('sort', this.sort);
                        else params.delete('sort');

                        const path = this.base + '/' + this.current;
                        const query = params.toString();
                        const pretty = path + (query ? '?' + query : '');
                        params.set('ajax', '1');
                        const url = path + '?' + params.toString();

                        fetch(url, {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then((response) => {
                                if (!response.ok) throw new Error('Could not load category products.');
                                return response.text();
                            })
                            .then((html) => {
                                var target = document.getElementById('category-results');
                                if (target) target.innerHTML = html;
                                window.history.replaceState({}, '', pretty);
                                this.refreshCartBadges();
                            })
                            .catch(() => {})
                            .finally(() => {
                                this.loading = false;
                            });
                    },

                    refreshCartBadges() {
                        // Re-seed the View Cart / Add buttons already rendered server-side
                        if (typeof window.updateCartBadges === 'function' && typeof window.__cartCount === 'number') {
                            window.updateCartBadges(window.__cartCount);
                        }
                    }
                };
            }
        </script>
    @endpush

    @push('scripts')
        <script type="application/ld+json">{!! json_encode([
            '@context'    => 'https://schema.org',
            '@type'       => 'CollectionPage',
            'name'        => $category['name'],
            'description' => $seo['description'],
            'url'         => url()->current(),
            'image'       => $seo['image'],
        ], JSON_UNESCAPED_SLASHES) !!}</script>
    @endpush
@endsection
