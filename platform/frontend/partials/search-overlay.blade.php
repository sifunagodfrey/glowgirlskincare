{{-- Full-width search panel floating over the page, not a layout-expanding search bar. --}}
<div x-show="searchOpen" x-cloak x-transition.opacity.duration.150ms
     @click.outside="searchOpen = false; sugOpen = false"
     @scroll.window="if (searchOpen) { searchOpen = false; sugOpen = false }"
     @wheel.window="if (searchOpen) { searchOpen = false; sugOpen = false }"
     @touchmove.window="if (searchOpen) { searchOpen = false; sugOpen = false }"
     class="absolute inset-x-0 top-full z-[70] max-h-[calc(100dvh-75px)] sm:max-h-[calc(100dvh-81px)] lg:max-h-[calc(100dvh-71px)] overflow-y-auto border-t border-gray-300 bg-white text-gray-900 shadow-lg"
     role="dialog" aria-label="Search products" aria-modal="false">
    <div class="mx-auto w-full max-w-[1440px] px-5 pt-6 pb-8 sm:px-10 lg:px-20 lg:pt-7 lg:pb-9">
        <div class="max-w-[560px]">
            <form method="GET" action="{{ route('frontend.search') }}" @submit="sugOpen = false"
                  class="flex items-center gap-3 border-b border-gray-200 pb-3">
                <button type="submit" aria-label="Submit product search" class="shrink-0 text-gray-900 hover:text-primary">
                    <i class="fas fa-search text-lg"></i>
                </button>
                <input x-ref="searchInput" x-model="q" @input="fetchSuggestions()" type="search" name="q"
                       placeholder="What are you looking for?" autocomplete="off"
                       class="min-w-0 flex-1 border-0 bg-transparent p-0 text-base text-gray-900 placeholder:text-gray-700 outline-none focus:border-0 focus:ring-0"
                       aria-label="Search skincare products" />
                <button type="button" @click="searchOpen = false; sugOpen = false" aria-label="Close search"
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-gray-700 hover:bg-gray-100 hover:text-primary">
                    <i class="far fa-times-circle text-lg"></i>
                </button>
            </form>

            <div x-show="q.trim().length < 2" class="pt-8">
                <h2 class="mb-4 text-sm font-medium text-gray-500">Shop by Category</h2>
                <div class="flex flex-col gap-3.5">
                    @foreach (($parentCategories ?? collect())->reject(fn ($category) => $category->slug === 'uncategorized')->take(5) as $category)
                        <a href="{{ route('frontend.categories.show', $category->slug) }}" class="text-base text-gray-900 hover:text-primary">
                            {{ $category->name }}
                        </a>
                    @endforeach
                    <a href="{{ route('frontend.products') }}" class="text-base text-gray-900 hover:text-primary">All Products</a>
                </div>
            </div>

            <div x-show="q.trim().length >= 2" x-cloak class="pt-6">
                <h2 class="mb-3 text-sm font-medium text-gray-500">Matching products</h2>
                <div x-show="results.length" class="divide-y divide-gray-100">
                    <template x-for="item in results" :key="item.id">
                        <a :href="'{{ url('product') }}/' + item.slug" class="flex items-center gap-3 py-3 hover:text-primary">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-md bg-gray-50">
                                <img x-show="item.thumb" :src="item.thumb" :alt="item.name" class="h-full w-full object-contain" />
                                <i x-show="!item.thumb" class="fas fa-box-open text-gray-300"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium" x-text="item.name"></span>
                                <span class="block truncate text-xs text-gray-500" x-text="item.category"></span>
                            </span>
                            <span class="shrink-0 text-xs font-semibold text-red-700" x-text="item.price_display"></span>
                        </a>
                    </template>
                </div>
                <a :href="'{{ route('frontend.search') }}?q=' + encodeURIComponent(q)"
                   class="mt-4 inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline">
                    <i class="fas fa-search"></i> View all results for “<span x-text="q"></span>”
                </a>
            </div>
        </div>
    </div>
</div>
