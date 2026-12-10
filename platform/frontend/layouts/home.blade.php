{{-- Homepage layout using the shared storefront navigation. --}}
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {{-- SEO --}}
    <meta name="description" content="@yield('meta_description', ($branding['site_name'] ?? config('app.name')) . ' offers convenient online shopping and delivery.')">
    <meta name="keywords" content="@yield('meta_keywords', 'skincare, Kenya, face care, cleansers, serums')">
    <meta name="author" content="{{ ($branding['site_name'] ?? config('app.name')) }}">

    {{-- Open Graph --}}
    <meta property="og:title" content="@yield('og_title', ($branding['site_name'] ?? config('app.name')))">
    <meta property="og:description" content="@yield('og_description', 'Shop skincare with delivery across Kenya.')">
    <meta property="og:image" content="@yield('og_image', $branding['share_image'])">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ ($branding['site_name'] ?? config('app.name')) }}">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', ($branding['site_name'] ?? config('app.name')))">
    <meta name="twitter:description" content="@yield('og_description', 'Shop skincare online.')">
    <meta name="twitter:image" content="@yield('og_image', $branding['share_image'])">

    <title>@yield('title', ($branding['site_name'] ?? config('app.name')))</title>

    <link rel="icon" href="{{ $branding['site_icon'] }}">
    <link rel="apple-touch-icon" href="{{ $branding['apple_touch_icon'] }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.branding')

</head>

<body class="bg-[color:var(--homepage-background-color)] text-text flex flex-col min-h-screen">

    @include('frontend.partials.topbar')
    @include('frontend.partials.header')

    {{-- Page Content --}}
    <main class="storefront-main flex-1 !bg-[color:var(--homepage-background-color)]">
        @yield('content')
    </main>

    {{-- Footer --}}
    @include('frontend.partials.footer')

    @include('frontend.partials.cookie-consent')
    @include('frontend.partials.storefront-popups')

    {{-- Page scripts --}}
    @stack('scripts')

    @include('frontend.partials.whatsapp-float')
    {{-- @include('frontend.partials.bottom-nav') --}}
    @include('frontend.partials.cart-runtime')
</body>

</html>
