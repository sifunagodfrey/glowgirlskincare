<?php

namespace App\Http\Middleware;

use App\Support\ComingSoon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows the Coming Soon page for the public storefront while it is switched on.
 *
 * Always allowed through:
 *  - the admin portal (ADMIN_DOMAIN host, or the /manage prefix locally)
 *  - payment callbacks / webhooks (so payments in progress still complete)
 *  - newsletter sign-up (used by the Coming Soon page itself)
 *  - signed-in admins, and anyone who opened the secret preview link
 *
 * Everyone else gets HTTP 503 + Retry-After, which tells search engines the
 * closure is temporary so rankings are not harmed.
 */
class ComingSoonMode
{
    private const PREVIEW_COOKIE = 'coming_soon_preview';

    private const EXEMPT_PATHS = [
        'manage', 'manage/*',
        'payments/*',
        'newsletter/subscribe', 'newsletter/unsubscribe/*',
        'up',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $settings = ComingSoon::settings();

        if (! ComingSoon::active($settings) || $this->isExempt($request)) {
            return $next($request);
        }

        // Secret preview link: ?preview=KEY sets a 7-day cookie, then redirects to the clean URL.
        $key = $settings['preview_key'];
        if ($key && $request->query('preview') !== null) {
            if (hash_equals($key, (string) $request->query('preview'))) {
                return redirect($request->fullUrlWithoutQuery('preview'))
                    ->withCookie(cookie(self::PREVIEW_COOKIE, hash('sha256', $key), 60 * 24 * 7, '/', null, $request->isSecure(), true, false, 'lax'));
            }
        }

        if ($key && hash_equals(hash('sha256', $key), (string) $request->cookie(self::PREVIEW_COOKIE))) {
            return $next($request);
        }

        // Signed-in admins can browse the storefront normally.
        $user = $request->user();
        if ($user && $user->roles()->whereIn('slug', ['super_admin', 'admin'])->exists()) {
            return $next($request);
        }

        return $this->block($request, $settings);
    }

    private function isExempt(Request $request): bool
    {
        $adminDomain = (string) config('app.admin_domain', env('ADMIN_DOMAIN', ''));
        if ($adminDomain !== '' && $request->getHost() === $adminDomain) {
            return true;
        }

        return $request->is(self::EXEMPT_PATHS);
    }

    private function block(Request $request, array $settings): Response
    {
        $launchAt   = $settings['launch_at'];
        $retryAfter = $launchAt ? max(60, now()->diffInSeconds($launchAt)) : 3600;

        $headers = [
            'Retry-After'   => (string) $retryAfter,
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ];

        if ($request->expectsJson()) {
            return response()->json(['message' => 'We are launching soon.'], 503, $headers);
        }

        return response()->view('frontend.coming-soon', [
            'title'    => $settings['title'],
            'message'  => $settings['message'],
            'launchAt' => $launchAt,
        ], 503, $headers);
    }
}
