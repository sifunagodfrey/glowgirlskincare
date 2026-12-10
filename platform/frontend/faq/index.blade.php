{{-- ---------------
-- FAQs Page
-- --------------- --}}
@extends('frontend.layouts.app')

{{-- ---------------
-- SEO
-- --------------- --}}
@section('title', 'Frequently Asked Questions | Glowgirl Skincare Kenya')
@section('meta_description', 'Find answers to the most common questions about skincare products, shopping, payments, and delivery on Glowgirl Skincare Kenya.')
@section('meta_keywords', 'Glowgirl Skincare Kenya FAQ, skincare questions Kenya, how to shop Glowgirl Skincare Kenya, Glowgirl Skincare Kenya delivery')
@section('og_title', 'Frequently Asked Questions | Glowgirl Skincare Kenya')
@section('og_description', 'Find answers to common questions about skincare products, shopping, payments, and delivery on Glowgirl Skincare Kenya.')

@section('content')

    {{-- ---------------
    -- Hero Section
    -- --------------- --}}
    <section class="relative py-20 border-b border-border overflow-hidden">

        <div class="absolute inset-0 bg-cover bg-center opacity-[0.10]"
            >
        </div>

        @include('frontend.partials.page-title-bg')

        <div class="relative max-w-7xl mx-auto px-6 text-center text-white">

            <h1 class="text-3xl md:text-4xl font-bold mb-4">Frequently Asked Questions</h1>

            <p class="max-w-2xl mx-auto text-white/90">
                Find answers to the most common questions about skincare products, shopping, payments, and delivery on Glowgirl Skincare Kenya.
            </p>

        </div>
    </section>

    {{-- ---------------
    -- FAQ Accordion
    -- --------------- --}}
    <section class="py-20 bg-white">

        <div class="max-w-4xl mx-auto px-6">

            <div class="space-y-4">
                @forelse ($faqs as $faq)
                    <details class="rounded-lg border border-border">
                        <summary class="cursor-pointer px-6 py-4 font-semibold text-text hover:bg-gray-50">
                            {{ $faq->question }}
                        </summary>
                        <p class="whitespace-pre-line px-6 pb-4 leading-relaxed text-muted">{{ $faq->answer }}</p>
                    </details>
                @empty
                    <p class="py-10 text-center text-muted">No questions published yet. Please check back soon.</p>
                @endforelse
            </div>

            @if ($faqs->isNotEmpty())
                <script type="application/ld+json">{!! json_encode([
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => $faqs->map(fn ($faq) => [
                        '@type' => 'Question',
                        'name' => $faq->question,
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq->answer],
                    ])->all(),
                ], JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
            @endif

        </div>
    </section>

    {{-- ---------------
    -- CTA Section
    -- --------------- --}}
    <section class="py-16 bg-gray-50 text-center">

        <div class="max-w-3xl mx-auto px-6">

            <h2 class="text-2xl font-bold mb-4">Still Have Questions?</h2>

            <p class="text-gray-500 mb-8">Our support team is ready to help you anytime.</p>

            <a href="{{ route('frontend.contact') }}"
                class="inline-block px-8 py-3 bg-primary text-white rounded-[12px] font-semibold hover:opacity-90 transition">
                Contact Support
            </a>

        </div>
    </section>

@endsection
