@extends('frontend.layouts.app')

@section('title', 'Glowgirl Skincare Kenya | Shop Skincare')
@section('meta_description', 'Shop cleansers, serums, moisturizers, masks and sun care at Glowgirl Skincare Kenya.')
@section('og_title', 'Glowgirl Skincare Kenya')

@php
    $asset = fn (string $image) => \App\Models\Core\Setting::brandAsset($image . '.webp');
    $shopUrl = route('frontend.products');
    $categoryUrl = fn (string $slug) => $categories->has($slug)
        ? route('frontend.categories.show', $categories->get($slug)->slug)
        : $shopUrl;

    $heroSlides = [
        [
            'title' => 'Find your everyday serum',
            'description' => 'Explore vitamin C, niacinamide, and hydrating serums for your routine.',
            'label' => 'Browse Serums',
            'url' => $categoryUrl('serums'),
            'image' => $asset('glowgirl-hero-serums'),
            'alt' => 'Serum dropper bottles arranged on a pale stone tray',
        ],
        [
            'title' => 'Try a nighttime face mask',
            'description' => 'Explore the Collagen Night Wrapping Mask and other overnight options.',
            'label' => 'Browse Masks',
            'url' => $categoryUrl('masks-exfoliants'),
            'image' => $asset('glowgirl-hero-wrapping-mask'),
            'alt' => 'A woman lifting a clear facial mask beside a rose-colored skincare tube',
        ],
        [
            'title' => 'Start with a gentle cleanse',
            'description' => 'Explore cleansing oils and gels for the first step of your routine.',
            'label' => 'Browse Cleansers',
            'url' => $categoryUrl('cleansers'),
            'image' => $asset('glowgirl-hero-cleanser'),
            'alt' => 'A woman patting her cheek beside a cleanser bottle and a folded towel',
        ],
        [
            'title' => 'Find your daily sunscreen',
            'description' => 'Explore tinted and invisible sunscreens for your everyday routine.',
            'label' => 'Browse Sun Care',
            'url' => $categoryUrl('sun-care'),
            'image' => $asset('glowgirl-hero-sun-care'),
            'alt' => 'A woman applying sunscreen beside a cream-colored tube',
        ],
    ];

    $adminSlides = $banners->filter(fn ($banner) => filled($banner->image_url))->map(function ($banner) use ($shopUrl) {
        $link = (string) $banner->link_url;
        $validLink = preg_match('~^(?:https://|/(?!/))~i', $link)
            || str_starts_with($link, rtrim(url('/'), '/') . '/');

        return [
            'title' => $banner->title ?: 'Glowgirl Skincare',
            'description' => $banner->subtitle ?: '',
            'label' => preg_replace('/^Shop\b/i', 'Browse', $banner->button_text ?: 'Browse Skincare'),
            'url' => $validLink ? $link : $shopUrl,
            'image' => $banner->image_url,
            'alt' => '',
        ];
    })->values()->all();
    $heroSlides = [$heroSlides[0], ...$adminSlides, ...array_slice($heroSlides, 1)];
@endphp

@section('og_image', $heroSlides[0]['image'])

@section('content')
    @include('frontend.home.hero', ['heroSlides' => $heroSlides])

    <div class="mx-auto max-w-7xl space-y-12 px-5 py-12 sm:px-8">
        @foreach ($productRails as $rail)
            <section aria-labelledby="home-{{ $rail['slug'] }}">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <h2 id="home-{{ $rail['slug'] }}" class="text-2xl font-bold text-primary">{{ $rail['title'] }}</h2>
                    @if ($rail['products']->isNotEmpty())
                        <a href="{{ $rail['fromCategory'] ? $categoryUrl($rail['slug']) : $shopUrl }}"
                            class="text-sm font-semibold underline"
                            aria-label="{{ $rail['fromCategory'] ? 'View all products in ' . $rail['title'] : 'Browse all products' }}">View all</a>
                    @endif
                </div>
                @if ($rail['products']->isNotEmpty())
                    @include('frontend.partials.product-rail', ['railProducts' => $rail['products']])
                @else
                    <p class="text-sm text-muted">Products coming soon.</p>
                @endif
            </section>
        @endforeach

        <section aria-labelledby="home-arrivals">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h2 id="home-arrivals" class="text-2xl font-bold text-primary">New Arrivals</h2>
                <a href="{{ route('frontend.products') }}" class="text-sm font-semibold underline">View all products</a>
            </div>
            @php
                $homeProducts = collect([$featuredProduct])->filter()->concat($newArrivals)->unique('id')->shuffle()->take(12);
            @endphp
            @if ($homeProducts->isNotEmpty())
                @include('frontend.partials.product-rail', ['railProducts' => $homeProducts])
            @else
                <p class="rounded-xl border border-border px-4 py-8 text-center text-muted">Our online skincare catalog is coming soon.</p>
            @endif
        </section>

        <section aria-labelledby="home-routine">
            <h2 id="home-routine" class="mb-5 text-2xl font-bold text-primary">Build Your Routine</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <a href="{{ $shopUrl }}" class="group overflow-hidden rounded-xl border border-border">
                    <img src="{{ $asset('glowgirl-home-routine') }}" alt="Cleanser, serum, and moisturizer on a beige bathroom shelf"
                        width="1200" height="800" loading="lazy" decoding="async" class="aspect-[3/2] w-full object-cover">
                    <div class="p-5">
                        <h3 class="text-lg font-bold group-hover:underline">Shop Routine Essentials</h3>
                        <p class="mt-1 text-sm text-muted">Start with a cleanser, serum, and moisturizer.</p>
                    </div>
                </a>
                <a href="{{ $categoryUrl('moisturizers') }}" class="group overflow-hidden rounded-xl border border-border">
                    <img src="{{ $asset('glowgirl-home-moisture') }}" alt="An open moisturizer jar on a warm beige stone tray"
                        width="1200" height="800" loading="lazy" decoding="async" class="aspect-[3/2] w-full object-cover">
                    <div class="p-5">
                        <h3 class="text-lg font-bold group-hover:underline">Shop Moisturizers</h3>
                        <p class="mt-1 text-sm text-muted">Browse lightweight gels and richer creams.</p>
                    </div>
                </a>
            </div>
        </section>
    </div>
@endsection
