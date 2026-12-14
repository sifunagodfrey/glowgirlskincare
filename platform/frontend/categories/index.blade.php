@extends('frontend.layouts.app')

@section('title', 'Shop Skincare by Category | Glowgirl Skincare')
@section('meta_description', 'Browse cleansers, serums, moisturizers, masks and sun care. Find the right skincare for your routine and order online or on WhatsApp.')
@section('og_title', 'Shop Skincare by Category | Glowgirl Skincare')
@section('og_description', 'Browse cleansers, serums, moisturizers, masks and sun care. Find the right skincare for your routine and order online or on WhatsApp.')
@section('og_image', \App\Models\Core\Setting::siteBranding()['share_image'])

@section('content')
    <div class="border-b border-border">
        <nav aria-label="Breadcrumb" class="mx-auto flex max-w-[1440px] items-center gap-3 px-4 py-4 text-sm lg:px-7 xl:px-10">
            <a href="{{ route('frontend.home') }}" class="text-muted hover:text-primary">Home</a>
            <i class="fas fa-chevron-right text-[9px] text-muted" aria-hidden="true"></i>
            <span aria-current="page" class="font-medium text-text">All Categories</span>
        </nav>
    </div>

    <div class="mx-auto max-w-[1440px] px-4 py-8 lg:px-7 xl:px-10">
        <h1 class="sr-only">All Categories</h1>
        @if ($categories->isNotEmpty())
            @component('frontend.partials.scroll-rail', [
                'railLabel' => 'categories',
                'columns' => 'auto-cols-[34%] sm:auto-cols-[20%] lg:auto-cols-[13%] xl:auto-cols-[10.8%]',
            ])
                @foreach ($categories as $category)
                    @php
                        $image = $category->featured_image ?: ($categoryImages[$category->id] ?? null);
                        $directory = $category->featured_image ? 'categories/featured/' : 'uploads/products/images/';
                        $imageUrl = filled($image)
                            ? asset(str_starts_with($image, 'uploads/') || str_starts_with($image, 'storage/') ? $image : $directory . $image)
                            : null;
                        $initial = mb_strtoupper(mb_substr($category->name, 0, 1));
                    @endphp
                    <li class="min-w-0 snap-start scroll-ml-1">
                        <a href="{{ route('frontend.categories.show', $category->slug) }}"
                            class="group block rounded-lg text-center text-sm font-medium text-text hover:text-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary">
                            <span class="flex aspect-square items-center justify-center overflow-hidden rounded-lg border border-border bg-white">
                                @if ($imageUrl)
                                    <img src="{{ $imageUrl }}" alt="" loading="lazy" decoding="async"
                                        class="h-full w-full object-cover motion-safe:transition-transform motion-safe:group-hover:scale-[1.04]">
                                @else
                                    <span class="text-3xl font-bold text-primary/50" aria-hidden="true">{{ $initial }}</span>
                                @endif
                            </span>
                            <span class="mt-2 block leading-snug">{{ $category->name }}</span>
                        </a>
                    </li>
                @endforeach
            @endcomponent
        @else
            <p class="py-8 text-center text-sm text-muted">No categories available yet.</p>
        @endif

        <section class="mt-9 sm:mt-12" aria-labelledby="all-products">
            <div class="mb-5 flex items-baseline justify-between gap-4">
                <h2 id="all-products" class="text-xl font-bold text-text sm:text-2xl">All Products</h2>
                <p class="text-sm text-muted">{{ number_format($products->total()) }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</p>
            </div>
            @if ($products->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($products as $product)
                        @include('frontend.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            @else
                <p class="rounded-lg border border-border bg-white px-5 py-12 text-center text-sm text-muted">No products available on this page.</p>
            @endif
            @if ($products->hasPages())
                <div class="mt-8">{{ $products->links() }}</div>
            @endif
        </section>
    </div>
@endsection
