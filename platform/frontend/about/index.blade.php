@extends('frontend.layouts.app')

@section('title', $page?->meta_title ?: 'About Glowgirl Skincare | Skincare for Glowing, Sun-Protected Skin')
@section('meta_description', $page?->meta_description ?: 'Learn about Glowgirl Skincare, your Kenyan destination for glowing, hydrated and sun-protected skin, and find our shops in Nairobi.')
@section('og_title', $page?->meta_title ?: 'About Glowgirl Skincare | Skincare for Glowing, Sun-Protected Skin')
@section('og_description', $page?->meta_description ?: 'Learn about Glowgirl Skincare, your Kenyan destination for glowing, hydrated and sun-protected skin, and find our shops in Nairobi.')
@section('og_image', \App\Models\Core\Setting::brandAsset('glowgirl-about.webp'))

@section('content')
    @include('frontend.partials.page-title', ['title' => $page?->title ?: 'About Glowgirl Skincare Kenya'])

    <section class="mx-auto grid max-w-7xl items-center gap-8 px-5 py-12 sm:px-8 lg:grid-cols-2 lg:gap-12">
        <img src="{{ \App\Models\Core\Setting::brandAsset('glowgirl-about.webp') }}"
            alt="A woman holding a moisturizer jar in a warmly lit studio"
            width="1200" height="800" loading="lazy" decoding="async"
            class="aspect-[3/2] w-full rounded-2xl object-cover object-center">

        <div class="space-y-6 text-text">
            @if (filled($page?->content))
                <div class="prose max-w-none">{!! $page->content !!}</div>
            @else
                <p>Glowgirl Skincare Kenya offers cleansers, serums, moisturizers, masks and sun care. Shop online or visit our Nairobi shops.</p>
            @endif
            @include('frontend.partials.contact-details')
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('frontend.products') }}" class="rounded-full bg-text px-5 py-2 font-semibold text-white">Shop Skincare</a>
                <a href="{{ route('frontend.contact') }}" class="rounded-full border border-text px-5 py-2 font-semibold">Contact Us</a>
            </div>
        </div>
    </section>
@endsection
