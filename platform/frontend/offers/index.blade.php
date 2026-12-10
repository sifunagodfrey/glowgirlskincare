@extends('frontend.layouts.app')

@section('title', 'Promotional Offers | Glowgirl Skincare Kenya')
@section('meta_description', 'Explore current skincare offers at Glowgirl Skincare Kenya. Filter by category, price and available options.')

@section('content')
@include('frontend.partials.filter-sidebar-style')
<style>
    .offers-filter-option { font-weight: 400; cursor: pointer; }
    .offers-filter-option:has(input:checked) { color: var(--primary-color, #5143a6); }
    .offers-filter-option input:checked { accent-color: var(--primary-color, #5143a6); }
    .offers-filter-heading { font-weight: 700; }
</style>

@include('frontend.partials.page-title', ['title' => 'Promotional Offers', 'assetName' => 'glowgirl-title-shop.webp'])

<section class="min-h-[40vh] bg-background py-8 sm:py-10">
    <div class="mx-auto max-w-[1440px] px-4 lg:px-7 xl:px-10">
        {{-- Mobile filters are collapsible; selecting an option submits immediately. --}}
        <details class="mb-5 rounded-xl border border-border bg-white p-4 md:hidden">
            <summary class="cursor-pointer font-bold text-text">Filters <i class="fas fa-filter ml-1 text-primary"></i></summary>
            <form method="GET" action="{{ route('frontend.limited-offers') }}" class="mt-4 space-y-4">
                @if(request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
                <fieldset class="space-y-2">
                    <legend class="offers-filter-heading mb-2 text-sm text-text">Price (KSh)</legend>
                    @foreach(['0-5000'=>'Under KSh 5,000','5000-20000'=>'KSh 5,000–20,000','20000-50000'=>'KSh 20,000–50,000','50000-100000'=>'KSh 50,000–100,000','100000+'=>'Over KSh 100,000'] as $range => $text)
                        <label class="offers-filter-option flex items-center gap-2 text-sm text-gray-700"><input type="radio" name="price_range" value="{{ $range }}" class="accent-primary" onchange="this.form.submit()" @checked($priceRange === $range)> {{ $text }}</label>
                    @endforeach
                </fieldset>
                <fieldset class="space-y-2">
                    <legend class="offers-filter-heading mb-2 text-sm text-text">Category</legend>
                    @foreach($categories as $category)
                        <label class="offers-filter-option flex items-center gap-2 text-sm text-gray-700"><input type="radio" name="category_id" value="{{ $category->id }}" class="accent-primary" onchange="this.form.submit()" @checked($selectedCategory == $category->id)> {{ $category->name }} <span class="text-muted">({{ $category->products_count }})</span></label>
                    @endforeach
                </fieldset>
                @foreach($availableFilters as $group)
                    <fieldset class="space-y-2">
                        <legend class="offers-filter-heading mb-2 text-sm text-text">{{ $group['name'] }}</legend>
                        @foreach($group['options'] as $option)
                            <label class="offers-filter-option flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="filters[{{ $group['id'] }}][]" value="{{ $option['value'] }}" class="accent-primary" onchange="this.form.submit()" @checked(in_array($option['value'], (array)($selectedFilters[$group['id']] ?? [])))> {{ $option['value'] }} <span class="text-muted">({{ $option['count'] }})</span></label>
                        @endforeach
                    </fieldset>
                @endforeach
                <a href="{{ route('frontend.limited-offers') }}" class="inline-block text-sm font-medium text-primary hover:underline">Clear filters</a>
            </form>
        </details>

        <div class="flex gap-6">
            <aside class="glowgirl-filter-sidebar hidden w-64 shrink-0 md:block">
                <div class="glowgirl-filter-header flex items-center justify-between gap-2">
                    <h2 class="glowgirl-filter-title"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0"><path d="M4 5h16l-6.5 7.5V19l-3 1.5v-8L4 5Z"/></svg><span>Filters</span></h2>
                    <a href="{{ route('frontend.limited-offers') }}" class="glowgirl-filter-reset text-sm text-primary hover:underline">Clear</a>
                </div>
                <div class="space-y-4">
                    <div class="rounded-xl border border-border bg-white p-4">
                        <h3 class="offers-filter-heading mb-3 text-sm text-text">Price (KSh)</h3>
                        <form method="GET" action="{{ route('frontend.limited-offers') }}" class="space-y-2">
                            @if($selectedCategory)<input type="hidden" name="category_id" value="{{ $selectedCategory }}">@endif
                            @if(request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
                            @foreach($selectedFilters as $groupId => $values)
                                @foreach((array) $values as $value)<input type="hidden" name="filters[{{ $groupId }}][]" value="{{ $value }}">@endforeach
                            @endforeach
                            @foreach(['0-5000'=>'Under KSh 5,000','5000-20000'=>'KSh 5,000–20,000','20000-50000'=>'KSh 20,000–50,000','50000-100000'=>'KSh 50,000–100,000','100000+'=>'Over KSh 100,000'] as $range => $text)
                                <label class="offers-filter-option flex items-center gap-2 text-sm text-gray-700"><input type="radio" name="price_range" value="{{ $range }}" class="accent-primary" onchange="this.form.submit()" @checked($priceRange === $range)> {{ $text }}</label>
                            @endforeach
                        </form>
                    </div>
                    @if($categories->isNotEmpty())
                        <div class="rounded-xl border border-border bg-white p-4">
                            <h3 class="offers-filter-heading mb-3 text-sm text-text">Category</h3>
                            <form method="GET" action="{{ route('frontend.limited-offers') }}" class="space-y-2">
                                @if($priceRange)<input type="hidden" name="price_range" value="{{ $priceRange }}">@endif
                                @if(request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
                                @foreach($selectedFilters as $groupId => $values)
                                    @foreach((array) $values as $value)<input type="hidden" name="filters[{{ $groupId }}][]" value="{{ $value }}">@endforeach
                                @endforeach
                                @foreach($categories as $category)
                                    <label class="offers-filter-option flex items-center gap-2 text-sm text-gray-700"><input type="radio" name="category_id" value="{{ $category->id }}" class="accent-primary" onchange="this.form.submit()" @checked($selectedCategory == $category->id)> {{ $category->name }} <span class="text-muted">({{ $category->products_count }})</span></label>
                                @endforeach
                            </form>
                        </div>
                    @endif
                    @if($availableFilters->isNotEmpty())
                        <form method="GET" action="{{ route('frontend.limited-offers') }}" class="space-y-4">
                            @if($selectedCategory)<input type="hidden" name="category_id" value="{{ $selectedCategory }}">@endif
                            @if($priceRange)<input type="hidden" name="price_range" value="{{ $priceRange }}">@endif
                            @if(request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
                            @foreach($availableFilters as $group)
                                <div class="rounded-xl border border-border bg-white p-4">
                                    <h3 class="offers-filter-heading mb-3 text-sm text-text">{{ $group['name'] }}</h3>
                                    <div class="space-y-2">
                                        @foreach($group['options'] as $option)
                                            <label class="offers-filter-option flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="filters[{{ $group['id'] }}][]" value="{{ $option['value'] }}" class="accent-primary" onchange="this.form.submit()" @checked(in_array($option['value'], (array)($selectedFilters[$group['id']] ?? [])))> {{ $option['value'] }} <span class="text-muted">({{ $option['count'] }})</span></label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </form>
                    @endif
                </div>
            </aside>
            <div class="min-w-0 flex-1">
        <div class="mb-5 flex flex-wrap items-center justify-end gap-3">
            {{-- Sorting remains here; no redundant offers heading. --}}
            <form action="{{ route('frontend.limited-offers') }}" method="GET" class="flex items-center gap-2 text-sm">
                @if($selectedCategory)<input type="hidden" name="category_id" value="{{ $selectedCategory }}">@endif
                @if($priceRange)<input type="hidden" name="price_range" value="{{ $priceRange }}">@endif
                @foreach($selectedFilters as $groupId => $values)
                    @foreach((array) $values as $value)
                        <input type="hidden" name="filters[{{ $groupId }}][]" value="{{ $value }}">
                    @endforeach
                @endforeach
                <label for="offers-sort" class="text-muted">Sort by</label>
                <select id="offers-sort" name="sort" onchange="this.form.submit()" class="rounded-full border border-border bg-white px-4 py-2 text-text outline-none focus:border-primary">
                    <option value="newest" @selected(request('sort', 'newest') === 'newest')>Newest First</option>
                    <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: Low to High</option>
                    <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: High to Low</option>
                    <option value="name_asc" @selected(request('sort') === 'name_asc')>Name: A–Z</option>
                </select>
            </form>
        </div>

                @if($products->count())
                    @include('frontend.partials.product-rail', ['railProducts' => $products])
                    <div class="mt-10">{{ $products->links() }}</div>
                @else
                    <div class="rounded-xl border border-border bg-white px-5 py-14 text-center">
                        <i class="fas fa-tags mb-4 text-3xl text-primary"></i>
                        <h2 class="mb-2 text-xl font-bold text-text">No offers match your selection</h2>
                        <p class="mb-5 text-sm text-muted">Try another filter or browse all products.</p>
                        <div class="flex flex-wrap justify-center gap-3">
                            <a href="{{ route('frontend.limited-offers') }}" class="rounded-full border border-border px-6 py-3 text-sm font-semibold text-text">Clear filters</a>
                            <a href="{{ route('frontend.products') }}" class="rounded-full bg-primary px-6 py-3 text-sm font-semibold text-white">View All Products</a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
