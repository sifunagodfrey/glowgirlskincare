@php
    $headerCategories = ($parentCategories ?? collect())->reject(fn ($category) => $category->slug === 'uncategorized');
@endphp

<header x-data="siteHeader()"
    @keydown.escape.window="sugOpen = false; mobileOpen = false; searchOpen = false"
    class="sticky top-0 z-50 border-b border-border bg-white text-text">

    <div class="mx-auto grid h-[74px] max-w-[1440px] grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-1 px-3 sm:h-20 sm:px-4 lg:flex lg:h-[70px] lg:gap-4 lg:px-7 xl:px-10">

        {{-- Mobile controls balance the logo on both sides. --}}
        <div class="flex min-w-0 items-center justify-self-start lg:hidden">
            <button type="button" @click="mobileOpen = true" class="flex h-11 w-8 items-center justify-center transition hover:opacity-75 sm:w-10"
                aria-label="Open menu" :aria-expanded="mobileOpen">
                <i class="fas fa-bars text-lg" aria-hidden="true"></i>
            </button>
            <button type="button" aria-label="Search"
                @click="searchOpen = !searchOpen; if (searchOpen) $nextTick(() => $refs.searchInput.focus())"
                class="flex h-11 w-8 items-center justify-center transition hover:opacity-75 sm:w-10">
                <i class="fas fa-search text-base" aria-hidden="true"></i>
            </button>
        </div>

        <a href="{{ route('frontend.home') }}" aria-label="{{ $branding['site_name'] ?? config('app.name') }} home"
            class="flex min-w-0 items-center justify-self-center lg:shrink-0">
            @include('frontend.partials.wordmark', [
                'logoClass' => 'h-12 sm:h-16 lg:h-10',
                'logoMaxWidthClass' => 'max-w-[40vw] sm:max-w-[220px] lg:max-w-[150px]',
                'wordmarkText' => 'Glowgirl',
                'wordmarkClass' => 'text-3xl text-text sm:text-5xl lg:text-2xl',
            ])
        </a>

        <nav class="hidden min-w-0 flex-1 items-center justify-center gap-3 text-sm font-medium lg:flex xl:gap-6" aria-label="Main">
            @foreach ($headerCategories->take(7) as $category)
                <a href="{{ route('frontend.categories.show', $category->slug) }}"
                    @if (request()->routeIs('frontend.categories.show') && request()->route('slug') === $category->slug) aria-current="page" @endif
                    class="max-w-[9rem] truncate capitalize hover:text-primary aria-[current=page]:underline aria-[current=page]:underline-offset-4"
                    title="{{ $category->name }}">{{ $category->name }}</a>
            @endforeach
        </nav>

        {{-- Right: search, account, cart --}}
        <div class="flex min-w-0 items-center justify-self-end sm:gap-2 lg:ml-auto lg:gap-5">
            <button type="button" aria-label="Search"
                @click="searchOpen = !searchOpen; if (searchOpen) $nextTick(() => $refs.searchInput.focus())"
                class="hidden transition hover:text-primary lg:inline-flex">
                <i class="fas fa-search text-base" aria-hidden="true"></i>
            </button>

            @auth
                <div class="relative hidden sm:block" x-data="{ accountOpen: false }" @click.away="accountOpen = false">
                    <button @click="accountOpen = !accountOpen" class="flex h-11 w-8 items-center justify-center gap-1.5 text-sm transition hover:text-primary sm:w-10 lg:h-auto lg:w-auto" aria-label="Account">
                        <i class="far fa-user text-base"></i>
                        <span class="hidden text-[13px] lg:inline">{{ Auth::user()->first_name ?? 'Account' }}</span>
                    </button>
                    <div x-show="accountOpen" x-cloak x-transition
                        class="absolute right-0 z-50 mt-4 w-48 border border-border bg-white py-2 text-text shadow-xl">
                        <a href="{{ route('client.dashboard') }}" class="block px-4 py-2 text-sm hover:bg-primary-light">Dashboard</a>
                        <a href="{{ route('client.orders.index') }}" class="block px-4 py-2 text-sm hover:bg-primary-light">My Orders</a>
                        <a href="{{ route('client.wishlist.index') }}" class="block px-4 py-2 text-sm hover:bg-primary-light">Saved Items</a>
                        <hr class="my-1 border-border">
                        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="w-full px-4 py-2 text-left text-sm hover:bg-primary-light">Log Out</button></form>
                    </div>
                </div>
                <a href="{{ route('client.dashboard') }}" aria-label="My Account" class="flex h-11 w-8 items-center justify-center transition hover:text-primary sm:hidden"><i class="far fa-user text-base"></i></a>
            @else
                <a href="{{ route('login') }}" aria-label="Login" class="flex h-11 w-8 items-center justify-center transition hover:text-primary sm:w-10 lg:h-auto lg:w-auto"><i class="far fa-user text-base"></i></a>
            @endauth

            <a href="{{ route('frontend.cart') }}" aria-label="Cart" class="relative flex h-11 w-8 items-center justify-center transition hover:text-primary sm:w-10 lg:h-auto lg:w-auto">
                @include('frontend.partials.cart-icon', ['iconClass' => 'text-base'])
                <span data-cart-badge class="absolute right-0 top-1 h-[16px] w-[16px] rounded-full bg-primary text-[9px] font-bold leading-none text-white lg:-right-2 lg:-top-2" style="display:none; align-items:center; justify-content:center;"></span>
            </a>
        </div>
    </div>

    @include('frontend.partials.search-overlay')

    {{-- Mobile drawer --}}
    <div x-show="mobileOpen" x-cloak class="fixed inset-0 z-[60] lg:hidden" x-transition.opacity>
        <div class="absolute inset-0 bg-black/40" @click="mobileOpen = false"></div>
        <div class="absolute left-0 top-0 flex h-full w-80 max-w-[85%] flex-col overflow-y-auto bg-white shadow-2xl"
            x-show="mobileOpen" x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0">
            <div class="flex h-14 shrink-0 items-center justify-between border-b border-border px-5">
                @include('frontend.partials.wordmark')
                <button @click="mobileOpen = false" aria-label="Close menu"><i class="fas fa-xmark text-xl"></i></button>
            </div>
            <nav class="flex flex-col px-5 py-3 text-base text-text" aria-label="Mobile">
                @foreach ($headerCategories as $category)
                    <div x-data="{ open: false }" class="border-b border-border/60">
                        <div class="flex items-center justify-between">
                            <a href="{{ route('frontend.categories.show', $category->slug) }}" class="flex-1 py-3 text-base capitalize">{{ $category->name }}</a>
                            @if ($category->children->isNotEmpty())
                                <button type="button" @click="open = !open" class="px-2 py-3" aria-label="Show {{ $category->name }} categories" :aria-expanded="open">
                                    <i class="fas fa-chevron-down text-[10px] transition-transform" :class="open ? 'rotate-180' : ''"></i>
                                </button>
                            @endif
                        </div>
                        @if ($category->children->isNotEmpty())
                            <ul x-show="open" x-cloak class="pb-3 pl-3 text-[13px]">
                                @foreach ($category->children as $child)
                                    <li><a href="{{ route('frontend.categories.show', $child->slug) }}" class="block py-1.5 text-[15px] capitalize text-muted hover:text-primary">{{ $child->name }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
                <a href="{{ route('frontend.track-order') }}" class="border-b border-border/60 py-3 text-base">Track Order</a>
                @auth
                    <a href="{{ route('client.dashboard') }}" class="mt-4 block rounded-full bg-text px-4 py-2.5 text-center text-sm font-semibold text-white">My Account</a>
                @else
                    <a href="{{ route('login') }}" class="mt-4 block rounded-full bg-text px-4 py-2.5 text-center text-sm font-semibold text-white">Login / Sign Up</a>
                @endauth
            </nav>
        </div>
    </div>
</header>

@push('scripts')
<script>
document.addEventListener('alpine:init', function () {
    if (window.__storefrontHeaderRegistered) return;
    window.__storefrontHeaderRegistered = true;
    Alpine.data('siteHeader', () => ({
        mobileOpen: false, searchOpen: false,
        q: '', results: [], sugOpen: false, timer: null,
        fetchSuggestions() {
            clearTimeout(this.timer);
            if (this.q.trim().length < 2) { this.results = []; this.sugOpen = false; return; }
            this.timer = setTimeout(() => {
                if (typeof axios === 'undefined') return;
                axios.get('{{ route('frontend.search.suggestions') }}', { params: { q: this.q } })
                    .then(response => { this.results = response.data; this.sugOpen = this.results.length > 0; })
                    .catch(() => { this.sugOpen = false; });
            }, 280);
        }
    }));
});
</script>
@endpush

