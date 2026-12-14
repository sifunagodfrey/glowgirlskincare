@php
    $policyRoutes = [
        'refund-policy' => 'frontend.refund-policy',
        'cookie-policy' => 'frontend.cookie-policy',
    ];
    $publicPages = \App\Models\Core\Page::active()
        ->whereIn('slug', array_keys($policyRoutes))
        ->get(['slug', 'title'])
        ->keyBy('slug');
    $shopCategories = ($parentCategories ?? collect())->reject(fn ($category) => $category->slug === 'uncategorized');
    $blogAvailable = \Illuminate\Support\Facades\Schema::hasTable('su_blog_posts')
        && \Illuminate\Support\Facades\Schema::hasTable('su_blog_categories');
@endphp

<footer class="mt-12 w-full border-t border-border bg-secondary text-sm text-[color:var(--footer-foreground-color)]">
    <div class="mx-auto grid max-w-[1440px] grid-cols-2 gap-x-6 gap-y-9 px-4 py-10 md:grid-cols-3 lg:px-7 xl:px-10">
        <div>
            <h2 class="mb-4 font-bold">Our Products</h2>
            <ul class="space-y-2.5">
                @foreach ($shopCategories as $category)
                    <li>
                        <a href="{{ route('frontend.categories.show', $category->slug) }}" class="hover:underline">
                            {{ $category->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        <div>
            <h2 class="mb-4 font-bold">Customer Care</h2>
            <ul class="space-y-2.5">
                <li><a href="{{ route('frontend.about') }}" class="hover:underline">About Glowgirl</a></li>
                <li><a href="{{ route('frontend.contact') }}" class="hover:underline">Contact Us</a></li>
                <li><a href="{{ route('frontend.track-order') }}" class="hover:underline">Track an Order</a></li>
                <li><a href="{{ route('frontend.faq') }}" class="hover:underline">FAQs</a></li>
                <li><a href="{{ route('frontend.privacy-policy.public') }}" class="hover:underline">Privacy Policy</a></li>
                <li><a href="{{ route('frontend.terms') }}" class="hover:underline">Terms and Conditions</a></li>
                @if ($blogAvailable)
                    <li><a href="{{ route('frontend.blog') }}" class="hover:underline">Blog</a></li>
                @endif
                @foreach ($policyRoutes as $slug => $routeName)
                    @if ($publicPages->has($slug))
                        <li><a href="{{ route($routeName) }}" class="hover:underline">{{ $publicPages[$slug]->title }}</a></li>
                    @endif
                @endforeach
                @auth
                    <li><a href="{{ route('client.dashboard') }}" class="hover:underline">My Account</a></li>
                @endauth
            </ul>
        </div>

        <div class="col-span-2 md:col-span-1">
            <h2 class="mb-4 font-bold">Get in Touch</h2>
            @include('frontend.partials.contact-details', ['showLocationLabels' => false])
            @if (!empty($site['socials']))
                <div class="mt-5 flex flex-wrap items-center gap-4">
                    @foreach ($site['socials'] as $network => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($network) }}"
                            class="transition hover:text-primary">
                            @if ($network === 'twitter')
                                <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                            @else
                                <i class="fab fa-{{ $network }} text-lg" aria-hidden="true"></i>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="border-t border-border bg-primary px-4 py-5 text-center text-xs font-medium text-white">
        <p>&copy; {{ date('Y') }} {{ $branding['site_name'] ?? config('app.name') }}. All rights reserved.</p>
    </div>
</footer>
