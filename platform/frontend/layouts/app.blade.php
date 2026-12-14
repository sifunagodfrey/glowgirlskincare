{{-- -------------------
     Frontend App Layout - Glowgirl Skincare Kenya
------------------- --}}
<!DOCTYPE html>
<html lang="en">

<head>

    {{-- Meta --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {{-- SEO Defaults --}}
    <meta name="description" content="@yield('meta_description', ($branding['site_name'] ?? config('app.name')) . ' offers convenient online shopping with M-Pesa checkout.')">
    <meta name="keywords" content="@yield('meta_keywords', ($branding['site_name'] ?? config('app.name')) . ', online shopping Kenya, ecommerce, M-Pesa')">
    <meta name="author" content="{{ ($branding['site_name'] ?? config('app.name')) }}">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Open Graph --}}
    <meta property="og:title" content="@yield('og_title', ($branding['site_name'] ?? config('app.name')))">
    <meta property="og:description" content="@yield('og_description', ($branding['site_name'] ?? config('app.name')) . ' offers convenient online shopping with M-Pesa checkout.')">
    <meta property="og:image" content="@yield('og_image', $branding['share_image'])">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ ($branding['site_name'] ?? config('app.name')) }}">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', ($branding['site_name'] ?? config('app.name')))">
    <meta name="twitter:description" content="@yield('og_description', ($branding['site_name'] ?? config('app.name')) . ' offers convenient online shopping with M-Pesa checkout.')">
    <meta name="twitter:image" content="@yield('og_image', $branding['share_image'])">

    {{-- Structured Data (encoded in PHP so Blade never parses the JSON-LD keys) --}}
    <script type="application/ld+json">{!! json_encode([
        '@context'    => 'https://schema.org',
        '@type'       => 'Organization',
        'name'        => ($branding['site_name'] ?? config('app.name')),
        'url'         => url('/'),
        'logo'        => $branding['logo_main'],
        'image'       => $branding['share_image'],
        'description' => ($branding['site_name'] ?? config('app.name')) . ' offers convenient online shopping across Kenya.',
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    {{-- Title --}}
    <title>@yield('title', ($branding['site_name'] ?? config('app.name')))</title>

    {{-- Favicon --}}
    <link rel="icon" href="{{ $branding['site_icon'] }}">
    <link rel="apple-touch-icon" href="{{ $branding['apple_touch_icon'] }}">

    {{-- Font Awesome is bundled via resources/css/app.css (Vite). --}}

    {{-- CSRF Token --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.branding')

    {{-- Primary-coloured scrollbar at the browser's default width (kept inline so it applies regardless of the build) --}}
    <style>
        html {
            scrollbar-color: var(--primary-color) transparent;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background-color: var(--primary-color);
            border-radius: 9999px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background-color: var(--primary-dark);
        }
    </style>

</head>

<body @class([
    'text-gray-800 flex flex-col min-h-screen',
    'bg-[color:var(--homepage-background-color)]' => request()->routeIs('frontend.home', 'home'),
    'bg-background' => ! request()->routeIs('frontend.home', 'home'),
])>

    {{-- Topbar --}}
    @include('frontend.partials.topbar')

    {{-- Header --}}
    @include('frontend.partials.header')

    {{-- Page Content --}}
    <main @class([
        'storefront-main flex-1',
        '!bg-[color:var(--homepage-background-color)]' => request()->routeIs('frontend.home', 'home'),
    ])>
        @yield('content')
    </main>

    {{-- Footer --}}
    @include('frontend.partials.footer')

    @include('frontend.partials.cookie-consent', ['analyticsId' => \App\Models\Core\Setting::get('analytics_id')])

    {{-- Newsletter sign-up pop-up --}}
    @include('frontend.partials.storefront-popups')

    {{-- Page scripts pushed by child views --}}
    @stack('scripts')

    @include('frontend.partials.whatsapp-chat')
    {{-- @include('frontend.partials.bottom-nav') --}}
    @include('frontend.partials.cart-runtime')
</body>

</html>
