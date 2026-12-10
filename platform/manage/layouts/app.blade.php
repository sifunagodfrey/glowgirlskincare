{{-- -------------------
     App Layout (Glowgirl Skincare Kenya Admin)
------------------- --}}
<!DOCTYPE html>
<html lang="en" x-data="layout()" x-init="init()" style="color-scheme: light;">

<head>
    {{-- -------------------
         Meta
    ------------------- --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- -------------------
         Title
    ------------------- --}}
    <title>@yield('title', config('app.name') . ' Admin')</title>
    {{-- Favicon --}}
    <link rel="icon" href="{{ $branding['site_icon'] }}">
    <link rel="apple-touch-icon" href="{{ $branding['apple_touch_icon'] }}">
    {{-- -------------------
         Assets (CSS + JS via Vite)
    ------------------- --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.branding')
    {{-- -------------------
         Page Level Styles (Optional)
    ------------------- --}}
    @stack('styles')
</head>

<body class="bg-background text-text overflow-hidden transition-colors duration-300">
    {{-- =========================
         MAIN APP WRAPPER
    ========================= --}}
    <div class="h-screen h-dvh flex" x-data="{ mobileOpen: false }" @keydown.escape.window="mobileOpen = false">
        {{-- -------------------
             Mobile Drawer Backdrop (below lg only)
        ------------------- --}}
        <div x-show="mobileOpen" x-cloak x-transition.opacity @click="mobileOpen = false"
            class="fixed inset-0 z-[450] bg-black/50 lg:hidden"></div>
        {{-- =========================
             SIDEBAR
        ========================= --}}
        <aside class="h-full">
            @include('manage.partials.sidebar')
        </aside>
        {{-- =========================
             MAIN AREA
        ========================= --}}
        <div class="flex-1 min-w-0 flex flex-col h-full">
            {{-- -------------------
                 TOPBAR
            ------------------- --}}
            <div class="shrink-0">
                @include('manage.partials.topbar')
            </div>
            {{-- -------------------
                 CONTENT
            ------------------- --}}
            <main class="admin-main relative flex-1 overflow-y-auto p-4 sm:p-6 no-scrollbar !bg-[color:var(--background-color)]">
                {{-- =========================
                     PAGE LOADER (content area only)
                ========================= --}}
                <div id="page-loader" style="display: none" aria-hidden="true"
                    class="absolute inset-0 z-[999] items-center justify-center
                           bg-background/80 backdrop-blur-sm
                           transition-opacity duration-300">
                    <div class="w-10 h-10 rounded-[12px] border-4 border-primary/20 border-t-primary animate-spin"></div>
                </div>
                @yield('content')
            </main>
        </div>
    </div>
    {{-- =========================
         GLOBAL SCRIPTS (STACK)
    ========================= --}}
    @stack('scripts')
    {{-- =========================
         PREDICTIVE SEARCH (global)
    ========================= --}}
    @include('manage.partials.searchable')
    {{-- =========================
         PAGE LOADER SCRIPT
    ========================= --}}
    <script>
        (() => {
            const loader = document.getElementById('page-loader');
            let recoveryTimer;

            function hideLoader() {
                clearTimeout(recoveryTimer);
                loader.style.display = 'none';
            }

            function showLoader() {
                clearTimeout(recoveryTimer);
                loader.style.display = 'flex';
                recoveryTimer = setTimeout(hideLoader, 8000);
            }

            window.addEventListener('pageshow', hideLoader);
            window.addEventListener('pagehide', hideLoader);
            window.addEventListener('popstate', hideLoader);

            document.addEventListener('click', event => {
                if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                const link = event.target.closest?.('a[href]');
                if (!link || (link.target && link.target !== '_self') || link.hasAttribute('download')) return;
                const destination = new URL(link.href, location.href);
                if (destination.origin !== location.origin || destination.protocol !== location.protocol) return;
                const sameDocument = destination.pathname === location.pathname && destination.search === location.search;
                if (sameDocument && (destination.hash || link.getAttribute('href').startsWith('#'))) return;
                showLoader();
            });

            document.addEventListener('submit', event => {
                const target = event.submitter?.formTarget || event.target.target;
                if (event.defaultPrevented || (target && target !== '_self')) return;
                showLoader();
            });
        })();
    </script>
</body>

</html>