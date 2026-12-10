@php
    $consentPages = \App\Models\Core\Page::active()
        ->whereIn('slug', ['cookie-policy', 'privacy-policy'])
        ->orderBy('slug')
        ->get(['slug', 'title']);
@endphp

<aside id="storefront-cookie-consent" hidden aria-labelledby="cookie-consent-title"
    data-analytics-id="{{ $analyticsId ?? '' }}"
    class="fixed inset-x-0 bottom-0 z-[80] max-h-[75vh] overflow-y-auto border-t border-border bg-white text-text shadow-lg"
    style="padding-bottom: env(safe-area-inset-bottom);">
    <div class="mx-auto flex max-w-[1440px] flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between lg:px-7 xl:px-10">
        <div>
            <h2 id="cookie-consent-title" class="text-base font-bold">Cookies and privacy</h2>
            <p class="mt-1 max-w-2xl text-sm leading-relaxed">
                We use essential cookies to keep the store and checkout working. With your permission, we also use
                analytics to understand how people use the store.
                @foreach ($consentPages as $page)
                    <a href="{{ route($page->slug === 'cookie-policy' ? 'frontend.cookie-policy' : 'frontend.privacy-policy.public') }}"
                        class="ml-1 font-semibold text-primary underline">{{ $page->title }}</a>
                @endforeach
            </p>
        </div>
        <div class="flex flex-wrap gap-2 sm:shrink-0">
            <button type="button" data-cookie-choice="rejected"
                class="min-h-11 rounded-lg border border-primary px-4 py-2 text-sm font-semibold text-primary hover:bg-primary-light">
                Reject optional cookies
            </button>
            <button type="button" data-cookie-choice="accepted"
                class="min-h-11 rounded-lg border border-primary bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark">
                Accept optional cookies
            </button>
        </div>
    </div>
</aside>

<script>
    (() => {
        const banner = document.getElementById('storefront-cookie-consent');
        const cookieName = 'glowgirl_cookie_consent';
        const lifetime = 7 * 24 * 60 * 60;
        const analyticsId = banner.dataset.analyticsId;
        let expiryTimer;
        let analyticsLoaded = false;
        let inPageChoice = null;

        function readPreference() {
            const cookie = document.cookie.split(';').map(value => value.trim())
                .find(value => value.startsWith(cookieName + '='));
            const match = cookie?.slice(cookieName.length + 1).match(/^(accepted|rejected)\.(\d{10})$/);
            const preference = match ? { choice: match[1], expiresAt: Number(match[2]) } : inPageChoice;

            return preference && preference.expiresAt * 1000 > Date.now() ? preference : null;
        }

        function refreshConsent() {
            const preference = readPreference();
            banner.hidden = Boolean(preference);
            clearTimeout(expiryTimer);

            if (preference) {
                expiryTimer = setTimeout(refreshConsent, preference.expiresAt * 1000 - Date.now());
            }

            if (!analyticsId) return;

            const accepted = preference?.choice === 'accepted' && preference !== inPageChoice;
            const disableKey = 'ga-disable-' + analyticsId;
            const wasAccepted = window[disableKey] === false;
            window[disableKey] = !accepted;
            if (!accepted || wasAccepted) return;

            window.dataLayer = window.dataLayer || [];
            const gtag = function () { window.dataLayer.push(arguments); };
            if (!analyticsLoaded) gtag('js', new Date());
            gtag('config', analyticsId, {
                cookie_expires: Math.ceil(preference.expiresAt - Date.now() / 1000),
                cookie_update: false,
                allow_google_signals: false,
                allow_ad_personalization_signals: false,
            });

            if (analyticsLoaded) return;

            analyticsLoaded = true;
            const tag = document.createElement('script');
            tag.async = true;
            tag.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(analyticsId);
            document.head.appendChild(tag);
        }

        banner.querySelectorAll('[data-cookie-choice]').forEach(button => {
            button.addEventListener('click', () => {
                const choice = button.dataset.cookieChoice;
                const expiresAt = Math.floor(Date.now() / 1000) + lifetime;
                const secure = location.protocol === 'https:' ? '; Secure' : '';
                inPageChoice = { choice, expiresAt };
                document.cookie = cookieName + '=' + choice + '.' + expiresAt
                    + '; Max-Age=' + lifetime + '; Path=/; SameSite=Lax' + secure;
                refreshConsent();
            });
        });

        window.addEventListener('pageshow', refreshConsent);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') refreshConsent();
        });
        refreshConsent();
    })();
</script>
