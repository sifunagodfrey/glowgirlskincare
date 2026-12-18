@extends('frontend.layouts.app')

@section('title', 'Shop Skincare | ' . config('app.name'))

@section('content')
@include('frontend.partials.filter-sidebar-style')
    <style>
      .catalog-page aside h4, .catalog-page aside a, .catalog-page aside label,
      .catalog-page aside span, .catalog-page aside input, .catalog-page aside button,
      .catalog-page .catalog-searchbar input, .catalog-page .catalog-searchbar select,
      .catalog-page .catalog-searchbar button { font-size: .875rem; }
      .catalog-page aside { width: 16rem; }
      .catalog-page .price-choice { font-weight: 400 !important; }
      .catalog-page aside .price-choice:has(input:checked) { color: var(--primary-color, #5143a6); }
      .catalog-page .price-choice input:checked { accent-color: var(--primary-color, #5143a6); }
      @media(max-width:767px){ .catalog-page aside { width: auto; } }
    </style>
    {{-- ---------------
    -- Page title: active category, search term, or "Products"
    -- --------------- --}}
    @php
        $activeCategory = request('category_id') ? $categories->find(request('category_id')) : null;

        if ($activeCategory) {
            $pageTitle = $activeCategory->name;
        } elseif (filled(request('search'))) {
            $pageTitle = 'Results for “' . request('search') . '”';
        } else {
            $pageTitle = 'Shop Skincare';
        }
    @endphp
    @include('frontend.partials.page-title', ['title' => $pageTitle, 'assetName' => 'glowgirl-title-shop.webp'])

    {{-- Grey band: page content sits on a soft grey so white cards stand out --}}
    <div class="catalog-page" style="background-color: var(--background-color);">
    <div class="max-w-7xl mx-auto px-4 py-6">

        {{-- ---------------
        -- Search + Sort Bar
        -- --------------- --}}
        {{-- @include('frontend.products.partials.purpose-filters', ['purposeAction' => route('frontend.products')]) --}}
        <form method="GET" action="{{ route('frontend.products') }}"
            class="catalog-searchbar flex flex-wrap items-center gap-3 mb-6">
                @foreach ($selectedPurposes as $purposeSlug)
                    <input type="hidden" name="purpose[]" value="{{ $purposeSlug }}">
                @endforeach

            {{-- Preserve active sidebar filters --}}
            @if (request('category_id'))
                <input type="hidden" name="category_id" value="{{ request('category_id') }}">
            @endif
            @if (request('brand_id'))
                <input type="hidden" name="brand_id" value="{{ request('brand_id') }}">
            @endif
            @if (request('label_id'))
                <input type="hidden" name="label_id" value="{{ request('label_id') }}">
            @endif
            @if ($filters['min_price'] !== '')
                <input type="hidden" name="min_price" value="{{ $filters['min_price'] }}">
            @endif
            @if ($filters['max_price'] !== '')
                <input type="hidden" name="max_price" value="{{ $filters['max_price'] }}">
            @endif
            @if ($filters['price_range'] !== '')
                <input type="hidden" name="price_range" value="{{ $filters['price_range'] }}">
            @endif
            @foreach ($selectedAttrs as $attrSlug => $valueSlugs)
                @foreach ($valueSlugs as $valueSlug)
                    <input type="hidden" name="attr[{{ $attrSlug }}][]" value="{{ $valueSlug }}">
                @endforeach
            @endforeach

            {{-- Search --}}
            <div class="flex-1 min-w-[200px] flex items-center bg-white border border-border rounded-[12px] overflow-hidden shadow-sm">
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Search products..."
                    class="flex-1 px-2 py-2.5 text-sm text-gray-800 outline-none bg-transparent border-0" >
                @if (request('search'))
                    <a href="{{ route('frontend.products', request()->except(['search', 'page'])) }}"
                        class="pr-3 text-gray-400 hover:text-red-400 transition text-xs">
                        <i class="fas fa-times"></i>
                    </a>
                @endif
            </div>

            {{-- Sort --}}
            <select name="sort" onchange="this.form.submit()"
                class="text-xs border border-border rounded-[12px] px-4 py-2.5 text-gray-600 outline-none bg-white shadow-sm focus:border-primary">
                <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Newest First</option>
                <option value="price_asc" {{ request('sort') === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                <option value="price_desc" {{ request('sort') === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>Name: A–Z</option>
                <option value="top_rated" {{ request('sort') === 'top_rated' ? 'selected' : '' }}>Top Rated</option>
                <option value="most_reviews" {{ request('sort') === 'most_reviews' ? 'selected' : '' }}>Most Reviews</option>
            </select>

            {{-- Search button (for keyboard users) --}}
            <button type="submit"
                class="bg-primary text-white text-xs font-semibold px-5 py-2.5 rounded-[12px] hover:opacity-90 transition shadow-sm">
                Search
            </button>
        </form>

        {{-- ---------------
        -- Active Filters Strip
        -- --------------- --}}
        @if (request('category_id') || request('brand_id') || request('label_id') || request('search') || request('min_price') || request('max_price') || request('price_range') || $selectedAttrs)
            <div class="flex flex-wrap items-center gap-2 mb-5">
                <span class="text-xs text-muted">Active filters:</span>
                @if (request('category_id') && $categories->find(request('category_id')))
                    <a href="{{ route('frontend.products', request()->except(['category_id', 'page'])) }}"
                        class="inline-flex items-center gap-1.5 bg-primary/10 text-primary text-xs font-medium px-3 py-1 rounded-[12px] hover:bg-primary/20 transition">
                        Category: {{ $categories->find(request('category_id'))->name }}
                        <i class="fas fa-times text-[9px]"></i>
                    </a>
                @endif
                @if (request('brand_id') && $brands->find(request('brand_id')))
                    <a href="{{ route('frontend.products', request()->except(['brand_id', 'page'])) }}"
                        class="inline-flex items-center gap-1.5 bg-primary/10 text-primary text-xs font-medium px-3 py-1 rounded-[12px] hover:bg-primary/20 transition">
                        Brand: {{ $brands->find(request('brand_id'))->name }}
                        <i class="fas fa-times text-[9px]"></i>
                    </a>
                @endif
                @if (request('label_id') && $labels->find(request('label_id')))
                    <a href="{{ route('frontend.products', request()->except(['label_id', 'page'])) }}"
                        class="inline-flex items-center gap-1.5 bg-primary/10 text-primary text-xs font-medium px-3 py-1 rounded-[12px] hover:bg-primary/20 transition">
                        Label: {{ $labels->find(request('label_id'))->name }}
                        <i class="fas fa-times text-[9px]"></i>
                    </a>
                @endif
                @if (request('search'))
                    <a href="{{ route('frontend.products', request()->except(['search', 'page'])) }}"
                        class="inline-flex items-center gap-1.5 bg-primary/10 text-primary text-xs font-medium px-3 py-1 rounded-[12px] hover:bg-primary/20 transition">
                        "{{ request('search') }}"
                        <i class="fas fa-times text-[9px]"></i>
                    </a>
                @endif
                @if ($filters['price_range'] !== '' || $filters['min_price'] !== '' || $filters['max_price'] !== '')
                    <a href="{{ route('frontend.products', request()->except(['min_price', 'max_price', 'price_range', 'page'])) }}"
                        class="inline-flex items-center gap-1.5 bg-primary/10 text-primary text-xs font-medium px-3 py-1 rounded-[12px] hover:bg-primary/20 transition">
                        @if ($filters['price_range'] !== '')
                            Price: {{ match ($filters['price_range']) { '0-5000' => 'Under KSh 5K', '5000-20000' => 'KSh 5K–20K', '20000-50000' => 'KSh 20K–50K', '50000-100000' => 'KSh 50K–100K', '100000+' => 'Over KSh 100K', default => $filters['price_range'] } }}
                        @else
                            Price: KSh {{ $filters['min_price'] ?: '0' }} – {{ $filters['max_price'] ?: '∞' }}
                        @endif
                        <i class="fas fa-times text-[9px]"></i>
                    </a>
                @endif
                @foreach ($attributeFilters as $group)
                    @foreach ($group['values'] as $opt)
                        @if (in_array($opt->slug, $selectedAttrs[$group['slug']] ?? [], true))
                            @php
                                $remaining = array_values(array_diff($selectedAttrs[$group['slug']], [$opt->slug]));
                                $nextAttrs = $selectedAttrs;
                                $remaining ? ($nextAttrs[$group['slug']] = $remaining) : \Illuminate\Support\Arr::forget($nextAttrs, $group['slug']);
                            @endphp
                            <a href="{{ route('frontend.products', array_merge(request()->except(['attr', 'page']), $nextAttrs ? ['attr' => $nextAttrs] : [])) }}" rel="nofollow"
                                class="inline-flex items-center gap-1.5 bg-primary/10 text-primary text-xs font-medium px-3 py-1 rounded-[12px] hover:bg-primary/20 transition">
                                {{ $group['name'] }}: {{ $opt->value }}
                                <i class="fas fa-times text-[9px]"></i>
                            </a>
                        @endif
                    @endforeach
                @endforeach
            </div>
        @endif

        {{-- ---------------
        -- Product Count
        -- --------------- --}}
        <p class="text-sm text-muted mb-5">
            Showing <span class="font-semibold text-text">{{ $products->total() }}</span>
            {{ Str::plural('product', $products->total()) }}
        </p>

        {{-- ---------------
        -- Main Layout: Sidebar + Grid
        -- --------------- --}}
        <div class="flex gap-6">

            {{-- Sidebar Filters (desktop) --}}
            <aside class="glowgirl-filter-sidebar hidden md:block w-64 flex-shrink-0 space-y-4">
                <div class="glowgirl-filter-header flex items-center justify-between gap-2">
                    <h2 class="glowgirl-filter-title"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0"><path d="M4 5h16l-6.5 7.5V19l-3 1.5v-8L4 5Z"/></svg><span>Filters</span></h2>
                    <a href="{{ route('frontend.products') }}" class="glowgirl-filter-reset text-sm text-primary hover:underline">Clear</a>
                </div>

                {{-- ---------------
                -- Price Range Filter
                -- --------------- --}}
                <form method="GET" action="{{ route('frontend.products') }}" id="price-form">
                @foreach ($selectedPurposes as $purposeSlug)
                    <input type="hidden" name="purpose[]" value="{{ $purposeSlug }}">
                @endforeach
                    @foreach (request()->except(['min_price', 'max_price', 'price_range', 'condition', 'page', 'attr']) as $key => $value)
                        @if (is_array($value))
                            @foreach ($value as $v)
                                <input type="hidden" name="{{ $key }}[]" value="{{ $v }}">
                            @endforeach
                        @else
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    @foreach ($selectedAttrs as $attrSlug => $valueSlugs)
                        @foreach ($valueSlugs as $valueSlug)
                            <input type="hidden" name="attr[{{ $attrSlug }}][]" value="{{ $valueSlug }}">
                        @endforeach
                    @endforeach
                    <div class="bg-white border border-border rounded-[12px] p-4">
                        <h4 class="text-xs font-bold text-text uppercase tracking-wide mb-3">Price (KSh)</h4>
                        <div class="space-y-1.5">
                            @foreach (['0-5000' => 'Under KSh 5,000', '5000-20000' => 'KSh 5,000 – 20,000', '20000-50000' => 'KSh 20,000 – 50,000', '50000-100000' => 'KSh 50,000 – 100,000', '100000+' => 'Over KSh 100,000'] as $val => $lbl)
                                <label class="price-choice flex items-center gap-2 cursor-pointer group {{ $filters['price_range'] === $val ? 'text-primary' : 'text-gray-700' }}">
                                    <input type="radio" name="price_range" value="{{ $val }}"
                                           class="accent-primary"
                                           {{ $filters['price_range'] === $val ? 'checked' : '' }}
                                           onchange="this.closest('form').submit()">
                                    <span class="text-sm font-normal group-hover:text-primary transition">{{ $lbl }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                </form>



                {{-- ---------------
                -- Categories Filter
                -- --------------- --}}
                <div class="bg-white border border-border rounded-[12px] p-4">
                    <h4 class="text-xs font-bold text-text uppercase tracking-wide mb-3">Category</h4>
                    <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                        @foreach ($categories->filter(fn ($o) => $o->products_count > 0 || request('category_id') == $o->id) as $category)
                            @php
                                $isActive  = request('category_id') == $category->id;
                                $filterUrl = $isActive
                                    ? route('frontend.products', request()->except(['category_id', 'page']))
                                    : route('frontend.products', array_merge(request()->except(['category_id', 'page']), ['category_id' => $category->id]));
                            @endphp
                            <a href="{{ $filterUrl }}" rel="nofollow"
                                class="flex items-center justify-between gap-2 group cursor-pointer">
                                <div class="flex items-center gap-2">
                                    <span class="w-4 h-4 rounded flex-shrink-0 border-2 flex items-center justify-center transition
                                        {{ $isActive ? 'bg-primary border-primary' : 'border-gray-300 group-hover:border-primary' }}">
                                        @if ($isActive)
                                            <i class="fas fa-check text-white text-[8px]"></i>
                                        @endif
                                    </span>
                                    <span class="text-xs text-gray-600 group-hover:text-primary transition leading-tight">
                                        {{ $category->name }}
                                    </span>
                                </div>
                                <span class="text-[10px] text-muted flex-shrink-0">{{ $category->products_count }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- ---------------
                -- Brands Filter
                -- --------------- --}}
                @if ($brands->where('products_count', '>', 0)->isNotEmpty() || request('brand_id'))
                    <div class="bg-white border border-border rounded-[12px] p-4">
                        <h4 class="text-xs font-bold text-text uppercase tracking-wide mb-3">Brand</h4>
                        <div class="space-y-2 max-h-52 overflow-y-auto pr-1">
                            @foreach ($brands->filter(fn ($o) => $o->products_count > 0 || request('brand_id') == $o->id) as $brand)
                                @php
                                    $isActive  = request('brand_id') == $brand->id;
                                    $filterUrl = $isActive
                                        ? route('frontend.products', request()->except(['brand_id', 'page']))
                                        : route('frontend.products', array_merge(request()->except(['brand_id', 'page']), ['brand_id' => $brand->id]));
                                @endphp
                                <a href="{{ $filterUrl }}" rel="nofollow"
                                    class="flex items-center justify-between gap-2 group cursor-pointer">
                                    <div class="flex items-center gap-2">
                                        <span class="w-4 h-4 rounded flex-shrink-0 border-2 flex items-center justify-center transition
                                            {{ $isActive ? 'bg-primary border-primary' : 'border-gray-300 group-hover:border-primary' }}">
                                            @if ($isActive)
                                                <i class="fas fa-check text-white text-[8px]"></i>
                                            @endif
                                        </span>
                                        <span class="text-xs text-gray-600 group-hover:text-primary transition leading-tight">
                                            {{ $brand->name }}
                                        </span>
                                    </div>
                                    <span class="text-[10px] text-muted flex-shrink-0">{{ $brand->products_count }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- ---------------
                -- Labels Filter
                -- --------------- --}}
                @if ($labels->where('products_count', '>', 0)->isNotEmpty() || request('label_id'))
                    <div class="bg-white border border-border rounded-[12px] p-4">
                        <h4 class="text-xs font-bold text-text uppercase tracking-wide mb-3">Label</h4>
                        <div class="space-y-2">
                            @foreach ($labels->filter(fn ($o) => $o->products_count > 0 || request('label_id') == $o->id) as $label)
                                @php
                                    $isActive  = request('label_id') == $label->id;
                                    $filterUrl = $isActive
                                        ? route('frontend.products', request()->except(['label_id', 'page']))
                                        : route('frontend.products', array_merge(request()->except(['label_id', 'page']), ['label_id' => $label->id]));
                                @endphp
                                <a href="{{ $filterUrl }}" rel="nofollow"
                                    class="flex items-center justify-between gap-2 group cursor-pointer">
                                    <div class="flex items-center gap-2">
                                        <span class="w-4 h-4 rounded flex-shrink-0 border-2 flex items-center justify-center transition
                                            {{ $isActive ? 'bg-primary border-primary' : 'border-gray-300 group-hover:border-primary' }}">
                                            @if ($isActive)
                                                <i class="fas fa-check text-white text-[8px]"></i>
                                            @endif
                                        </span>
                                        <span class="text-xs text-gray-600 group-hover:text-primary transition leading-tight">
                                            <span class="inline-block w-2 h-2 rounded-[12px] mr-1 flex-shrink-0"
                                                style="background-color: {{ $label->color_code ?? '#9ca3af' }}"></span>
                                            {{ $label->name }}
                                        </span>
                                    </div>
                                    <span class="text-[10px] text-muted flex-shrink-0">{{ $label->products_count }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- ---------------
                -- Attribute Filters (Memory, Storage, Color... only when they exist in these results)
                -- --------------- --}}
                @include('frontend.products.partials.attribute-filters', ['mobile' => false])

            </aside>

            {{-- ---------------
            -- Product Grid
            -- --------------- --}}
            <div class="flex-1 min-w-0">

                {{-- Mobile filter toggle --}}
                <div class="md:hidden mb-4" x-data="{ open: false }">
                    <button @click="open = !open"
                        class="flex items-center gap-2 text-xs border border-border rounded-[12px] px-4 py-2 bg-white text-gray-600 shadow-sm">
                        <i class="fas fa-filter"></i>
                        Filters
                        @if (request('category_id') || request('brand_id') || request('label_id') || $selectedAttrs)
                            <span class="bg-primary text-white text-[10px] rounded-[12px] w-4 h-4 flex items-center justify-center">
                                {{ (request('category_id') ? 1 : 0) + (request('brand_id') ? 1 : 0) + (request('label_id') ? 1 : 0) + collect($selectedAttrs)->flatten()->count() }}
                            </span>
                        @endif
                    </button>

                    <div x-show="open" x-transition class="mt-3 space-y-3">
                        {{-- Price Range (mobile) --}}
                        <form method="GET" action="{{ route('frontend.products') }}">
                @foreach ($selectedPurposes as $purposeSlug)
                    <input type="hidden" name="purpose[]" value="{{ $purposeSlug }}">
                @endforeach
                            @foreach (request()->except(['min_price', 'max_price', 'price_range', 'condition', 'page', 'attr']) as $key => $value)
                                @if (is_array($value))
                                    @foreach ($value as $v)
                                        <input type="hidden" name="{{ $key }}[]" value="{{ $v }}">
                                    @endforeach
                                @else
                                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                @endif
                            @endforeach
                            @foreach ($selectedAttrs as $attrSlug => $valueSlugs)
                                @foreach ($valueSlugs as $valueSlug)
                                    <input type="hidden" name="attr[{{ $attrSlug }}][]" value="{{ $valueSlug }}">
                                @endforeach
                            @endforeach
                            <div class="bg-white border border-border rounded-[12px] p-4">
                                <h4 class="text-xs font-bold text-text uppercase tracking-wide mb-3">Price (KSh)</h4>
                                <div class="grid grid-cols-2 gap-1.5">
                                    @foreach (['0-5000' => 'Under KSh 5K', '5000-20000' => 'KSh 5K–20K', '20000-50000' => 'KSh 20K–50K', '50000-100000' => 'KSh 50K–100K', '100000+' => 'Over KSh 100K'] as $val => $lbl)
                                        <label class="price-choice flex items-center gap-1.5 text-sm font-normal px-2 py-1.5 rounded-[12px] border cursor-pointer transition
                                            {{ $filters['price_range'] === $val ? 'bg-primary text-white border-primary' : 'border-border text-gray-600' }}">
                                            <input type="radio" name="price_range" value="{{ $val }}" class="hidden"
                                                   {{ $filters['price_range'] === $val ? 'checked' : '' }}
                                                   onchange="this.closest('form').submit()">
                                            {{ $lbl }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </form>

                        {{-- Categories --}}
                        <div class="bg-white border border-border rounded-[12px] p-4">
                            <h4 class="text-xs font-bold text-text uppercase tracking-wide mb-3">Category</h4>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ($categories->filter(fn ($o) => $o->products_count > 0 || request('category_id') == $o->id) as $category)
                                    @php
                                        $isActive  = request('category_id') == $category->id;
                                        $filterUrl = $isActive
                                            ? route('frontend.products', request()->except(['category_id', 'page']))
                                            : route('frontend.products', array_merge(request()->except(['category_id', 'page']), ['category_id' => $category->id]));
                                    @endphp
                                    <a href="{{ $filterUrl }}" rel="nofollow"
                                        class="text-xs px-3 py-1.5 rounded-[12px] border transition text-center
                                        {{ $isActive ? 'bg-primary text-white border-primary' : 'border-border text-gray-600 hover:border-primary hover:text-primary' }}">
                                        {{ $category->name }}
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        {{-- Brands --}}
                        @if ($brands->where('products_count', '>', 0)->isNotEmpty() || request('brand_id'))
                            <div class="bg-white border border-border rounded-[12px] p-4">
                                <h4 class="text-xs font-bold text-text uppercase tracking-wide mb-3">Brand</h4>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ($brands->filter(fn ($o) => $o->products_count > 0 || request('brand_id') == $o->id) as $brand)
                                        @php
                                            $isActive  = request('brand_id') == $brand->id;
                                            $filterUrl = $isActive
                                                ? route('frontend.products', request()->except(['brand_id', 'page']))
                                                : route('frontend.products', array_merge(request()->except(['brand_id', 'page']), ['brand_id' => $brand->id]));
                                        @endphp
                                        <a href="{{ $filterUrl }}" rel="nofollow"
                                            class="text-xs px-3 py-1.5 rounded-[12px] border transition text-center
                                            {{ $isActive ? 'bg-primary text-white border-primary' : 'border-border text-gray-600 hover:border-primary hover:text-primary' }}">
                                            {{ $brand->name }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Labels --}}
                        @if ($labels->where('products_count', '>', 0)->isNotEmpty() || request('label_id'))
                            <div class="bg-white border border-border rounded-[12px] p-4">
                                <h4 class="text-xs font-bold text-text uppercase tracking-wide mb-3">Label</h4>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ($labels->filter(fn ($o) => $o->products_count > 0 || request('label_id') == $o->id) as $label)
                                        @php
                                            $isActive  = request('label_id') == $label->id;
                                            $filterUrl = $isActive
                                                ? route('frontend.products', request()->except(['label_id', 'page']))
                                                : route('frontend.products', array_merge(request()->except(['label_id', 'page']), ['label_id' => $label->id]));
                                        @endphp
                                        <a href="{{ $filterUrl }}" rel="nofollow"
                                            class="flex items-center justify-center gap-1.5 text-xs px-3 py-1.5 rounded-[12px] border transition text-center
                                            {{ $isActive ? 'bg-primary text-white border-primary' : 'border-border text-gray-600 hover:border-primary hover:text-primary' }}">
                                            <span class="inline-block w-2 h-2 rounded-[12px] flex-shrink-0"
                                                style="background-color: {{ $label->color_code ?? '#9ca3af' }}"></span>
                                            {{ $label->name }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Attribute filters (mobile) --}}
                        @include('frontend.products.partials.attribute-filters', ['mobile' => true])

                    </div>
                </div>

                @if ($products->isNotEmpty())
                    @include('frontend.partials.product-grid', ['railProducts' => $products])
                @else
                    <div class="text-center py-16">
                        <i class="fas fa-box-open text-4xl text-gray-200 mb-4 block"></i>
                        <p class="text-sm font-semibold text-text mb-1">No products found</p>
                        <p class="text-xs text-muted">Try adjusting your filters.</p>
                    </div>
                @endif

                {{-- ---------------
                -- Pagination
                -- --------------- --}}
                @if ($products->hasPages())
                    <div class="mt-8">
                        {{ $products->links() }}
                    </div>
                @endif

            </div>
        </div>

    </div>
    </div>

@endsection

