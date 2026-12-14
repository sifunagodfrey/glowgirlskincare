{{-- ---------------
-- Contact Us Page
-- --------------- --}}
@extends('frontend.layouts.app')

{{-- ---------------
-- SEO
-- --------------- --}}
@section('title', 'Contact Glowgirl Skincare | Nairobi Shops, WhatsApp & Support')
@section('meta_description',
    'Questions about skincare or your order? Contact Glowgirl Skincare in Kenya, find our Nairobi shops, or message us on WhatsApp for quick help.')
@section('meta_keywords', 'Glowgirl Skincare Kenya contact, support Glowgirl Skincare Kenya, Glowgirl Skincare Kenya customer care')
@section('og_title', 'Contact Glowgirl Skincare | Nairobi Shops, WhatsApp & Support')
@section('og_description', 'Questions about skincare or your order? Contact Glowgirl Skincare in Kenya, find our Nairobi shops, or message us on WhatsApp for quick help.')

@section('og_image', \App\Models\Core\Setting::brandAsset('glowgirl-title-contact.webp'))

@section('content')

    {{-- Breadcrumb --}}
    <div class="border-b border-border">
        <div class="max-w-7xl mx-auto px-4 md:px-6 py-3">
            <nav class="text-xs text-muted flex items-center gap-2" aria-label="Breadcrumb">
                <a href="{{ route('frontend.home') }}" class="hover:text-primary transition">Home</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-text font-medium">Contact Us</span>
            </nav>
        </div>
    </div>

    @include('frontend.partials.page-title', [
        'title' => 'Contact Us',
        'assetName' => 'glowgirl-title-contact.webp',
    ])

    {{-- Page body --}}
    <div style="background-color: var(--background-color);">
        <div class="max-w-6xl mx-auto px-4 md:px-6 py-10 md:py-14">

            <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,4fr)_minmax(0,5fr)] lg:gap-8">

                {{-- ===============================
                     LEFT: Contact details
                =============================== --}}
                <div class="brand-gradient relative overflow-hidden rounded-3xl p-7 text-white shadow-xl md:p-9">

                    {{-- Decorative circles --}}
                    <div class="absolute -top-12 -right-12 w-44 h-44 rounded-[12px] bg-white/10"></div>
                    <div class="absolute -bottom-16 -left-10 w-52 h-52 rounded-[12px] bg-white/5"></div>

                    <div class="relative">
                        <h2 class="text-xl font-bold mb-1.5">Contact Information</h2>
                        <p class="text-sm text-white/80 mb-8">Tell us what you need and we will point you in the right direction.</p>

                        <ul class="space-y-6">
                            @if ($site['phone'] ?? null)
                                <li>
                                    <a href="{{ $site['phone_href'] }}" class="flex items-start gap-4 group">
                                        <span
                                            class="w-11 h-11 rounded-[12px] bg-white/15 flex items-center justify-center flex-shrink-0 group-hover:bg-white group-hover:text-primary transition">
                                            <i class="fas fa-phone"></i>
                                        </span>
                                        <span>
                                            <span class="block text-xs uppercase tracking-wide text-white/70">Call Us</span>
                                            <span class="block text-sm font-semibold mt-0.5">{{ $site['phone'] }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endif

                            @if ($site['whatsapp_url'] ?? null)
                                <li>
                                    <a href="{{ $site['whatsapp_url'] }}" target="_blank" rel="noopener"
                                        class="flex items-start gap-4 group">
                                        <span
                                            class="w-11 h-11 rounded-[12px] bg-white/15 flex items-center justify-center flex-shrink-0 group-hover:bg-white group-hover:text-green-600 transition">
                                            <i class="fab fa-whatsapp text-lg"></i>
                                        </span>
                                        <span>
                                            <span
                                                class="block text-xs uppercase tracking-wide text-white/70">WhatsApp</span>
                                            <span class="block text-sm font-semibold mt-0.5">Chat with us instantly</span>
                                        </span>
                                    </a>
                                </li>
                            @endif

                            @if ($site['email'] ?? null)
                                <li>
                                    <a href="mailto:{{ $site['email'] }}" class="flex items-start gap-4 group">
                                        <span
                                            class="w-11 h-11 rounded-[12px] bg-white/15 flex items-center justify-center flex-shrink-0 group-hover:bg-white group-hover:text-primary transition">
                                            <i class="fas fa-envelope"></i>
                                        </span>
                                        <span>
                                            <span class="block text-xs uppercase tracking-wide text-white/70">Email</span>
                                            <span
                                                class="block text-sm font-semibold mt-0.5 break-all">{{ $site['email'] }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endif

                        </ul>

                        {{-- Socials --}}
                        @if (!empty($site['socials'] ?? []))
                            <div class="mt-9 pt-6 border-t border-white/15">
                                <p class="text-xs uppercase tracking-wide text-white/70 mb-3">Follow Us</p>
                                <div class="flex items-center gap-2.5">
                                    @php
                                        $socialIcons = [
                                            'facebook' => 'fab fa-facebook-f',
                                            'instagram' => 'fab fa-instagram',
                                            'twitter' => 'fab fa-x-twitter',
                                            'tiktok' => 'fab fa-tiktok',
                                            'youtube' => 'fab fa-youtube',
                                            'linkedin' => 'fab fa-linkedin-in',
                                        ];
                                    @endphp
                                    @foreach ($site['socials'] as $network => $url)
                                        <a href="{{ $url }}" target="_blank" rel="noopener"
                                            aria-label="{{ ucfirst($network) }}"
                                            class="w-9 h-9 rounded-[12px] bg-white/15 flex items-center justify-center hover:bg-white hover:text-primary hover:-translate-y-0.5 transition-all">
                                            <i class="{{ $socialIcons[$network] ?? 'fas fa-link' }} text-sm"></i>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>


                @if (!empty($site['locations']))
                    <section id="business-locations" class="space-y-4" aria-labelledby="find-us-heading">
                        <h2 id="find-us-heading" class="text-xl font-bold text-text">Find Us</h2>
                        @foreach ($site['locations'] as $location)
                            <article class="overflow-hidden rounded-3xl border border-border bg-white">
                                <div class="flex flex-wrap items-start justify-between gap-3 p-5 sm:px-6">
                                    <div>
                                        <h3 class="font-semibold text-text">{{ $location['label'] }}</h3>
                                        <p class="mt-1 whitespace-pre-line text-sm text-muted">{{ $location['address'] }}</p>
                                    </div>
                                    @if ($location['map_link'])
                                        <a href="{{ $location['map_link'] }}" target="_blank" rel="noopener"
                                            class="inline-flex items-center gap-2 text-sm font-semibold text-text underline underline-offset-4 hover:text-primary">
                                            <i class="fas fa-diamond-turn-right" aria-hidden="true"></i>
                                            Get directions
                                        </a>
                                    @endif
                                </div>
                                @if ($location['map_embed_url'])
                                    <iframe src="{{ $location['map_embed_url'] }}" title="Map for {{ $location['label'] }}"
                                        class="block h-[260px] w-full border-0 md:h-[320px]" loading="lazy"
                                        allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
                                @endif
                            </article>
                        @endforeach
                    </section>
                @endif
            </div>
        </div>
    </div>
@endsection
