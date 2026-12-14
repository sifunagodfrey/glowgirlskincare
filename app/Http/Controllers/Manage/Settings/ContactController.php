<?php

/* -------------------
   Admin contact and social settings - manage the public email, phone,
   WhatsApp number, location and social media links shown in the site
   header, footer and contact page.
------------------- */

namespace App\Http\Controllers\Manage\Settings;

use App\Http\Controllers\Controller;
use App\Models\Core\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class ContactController extends Controller
{
    // ---------------
    // The managed keys with their form labels and help text
    // ---------------
    private const FIELDS = [
        'contact_email'    => ['label' => 'Support Email',     'help' => 'Shown in the top bar, footer and contact page.'],
        'contact_phone'    => ['label' => 'Phone Number',      'help' => 'Shown in the top bar, footer and contact page.'],
        'contact_phone_alt' => ['label' => 'Alternative Phone Number', 'help' => 'Optional. Shown next to the main phone number in the footer and contact details, separated by a |.'],
        'contact_whatsapp' => ['label' => 'WhatsApp Number',   'help' => 'International format without plus, e.g. 254758821800. Used for wa.me chat links.'],
        'contact_location_1_address' => ['label' => 'Address', 'help' => 'Leave blank to hide this location.'],
        'contact_location_1_map' => ['label' => 'Google Maps (optional)', 'help' => 'Paste a Google Maps link, embed code, or coordinates. Leave blank to use the address.'],
        'contact_location_2_address' => ['label' => 'Address', 'help' => 'Leave blank to hide this location.'],
        'contact_location_2_map' => ['label' => 'Google Maps (optional)', 'help' => 'Paste a Google Maps link, embed code, or coordinates. Leave blank to use the address.'],
        'social_facebook'  => ['label' => 'Facebook URL',      'help' => 'Full page URL. Leave blank to hide the icon.'],
        'social_instagram' => ['label' => 'Instagram URL',     'help' => 'Full profile URL. Leave blank to hide the icon.'],
        'social_twitter'   => ['label' => 'X (Twitter) URL',   'help' => 'Full profile URL. Leave blank to hide the icon.'],
        'social_tiktok'    => ['label' => 'TikTok URL',        'help' => 'Full profile URL. Leave blank to hide the icon.'],
        'social_youtube'   => ['label' => 'YouTube URL',       'help' => 'Full channel URL. Leave blank to hide the icon.'],
        'social_linkedin'  => ['label' => 'LinkedIn URL',      'help' => 'Full page URL. Leave blank to hide the icon.'],
    ];

    // ---------------
    // Settings form
    // ---------------
    public function index(): View
    {
        $stored = Setting::whereIn('setting_key', array_keys(self::FIELDS))
            ->pluck('setting_value', 'setting_key')
            ->toArray();

        $stored = array_replace($stored, Setting::businessLocationSettings());

        $fields = [];
        foreach (self::FIELDS as $key => $meta) {
            $fields[$key] = $meta + ['value' => $stored[$key] ?? ''];
        }

        return view('manage.settings.contact.index', compact('fields'));
    }

    // ---------------
    // Persist settings
    // ---------------
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'contact_email'    => 'nullable|email|max:150',
            'contact_phone'    => 'nullable|string|max:30',
            'contact_phone_alt' => 'nullable|string|max:30',
            'contact_whatsapp' => 'nullable|string|max:20|regex:/^[0-9 +]*$/',
            'contact_location_1_address' => 'nullable|string|max:500',
            'contact_location_1_map' => 'nullable|string|max:2000',
            'contact_location_2_address' => 'nullable|string|max:500',
            'contact_location_2_map' => 'nullable|string|max:2000',
            'social_facebook'  => 'nullable|url|max:255',
            'social_instagram' => 'nullable|url|max:255',
            'social_twitter'   => 'nullable|url|max:255',
            'social_tiktok'    => 'nullable|url|max:255',
            'social_youtube'   => 'nullable|url|max:255',
            'social_linkedin'  => 'nullable|url|max:255',
        ]);

        // ---------------
        // Map location. A short Google share link (maps.app.goo.gl/...) cannot be
        // embedded itself, but it redirects to the full Google Maps link, so follow
        // that redirect once here and store the full link instead.
        // ---------------
        foreach (['contact_location_1_map', 'contact_location_2_map'] as $key) {
            $mapInput = trim((string) ($validated[$key] ?? ''));
            if ($mapInput === '') {
                continue;
            }

            if ($this->isShortMapLink($mapInput)) {
                $mapInput = $this->expandShortMapLink($mapInput) ?? $mapInput;
            }

            if (Setting::mapEmbedUrl($mapInput) === null) {
                return back()->withInput()->withErrors([
                    $key => 'Use a Google Maps share link, embed code, address, or coordinates.',
                ]);
            }

            $validated[$key] = $mapInput;
        }

        DB::transaction(function () use ($validated) {
            foreach ($validated as $key => $value) {
                Setting::updateOrCreate(
                    ['setting_key' => $key],
                    ['setting_value' => trim((string) $value)]
                );
            }
        });

        Cache::forget('site_settings_all');

        return redirect()->route('manage.settings.contact.index')
            ->with('success', 'Contact and social settings saved.');
    }

    // ---------------
    // maps.app.goo.gl/xxxx or goo.gl/maps/xxxx style links
    // ---------------
    private function isShortMapLink(string $value): bool
    {
        if (! preg_match('#^https?://#i', $value)) {
            return false;
        }

        $host = strtolower((string) parse_url($value, PHP_URL_HOST));
        $path = (string) parse_url($value, PHP_URL_PATH);

        return $host === 'maps.app.goo.gl' || ($host === 'goo.gl' && str_starts_with($path, '/maps'));
    }

    // ---------------
    // Follow the short link's redirects (without downloading any page) until it
    // lands on a google.com/maps URL. Returns null if it cannot be resolved.
    // ---------------
    private function expandShortMapLink(string $url): ?string
    {
        $current = $url;

        for ($i = 0; $i < 5; $i++) {
            $host = strtolower((string) parse_url($current, PHP_URL_HOST));

            if (preg_match('/^(www\.|maps\.)?google\.[a-z.]+$/', $host)) {
                return $current;
            }

            if ($host !== 'maps.app.goo.gl' && $host !== 'goo.gl') {
                return null;
            }

            try {
                $response = Http::timeout(8)
                    ->withOptions(['allow_redirects' => false])
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; StoreSettings/1.0)'])
                    ->get($current);
            } catch (\Throwable $e) {
                return null;
            }

            $next = $response->header('Location');
            if (! $next) {
                return null;
            }

            $current = $next;
        }

        return null;
    }
}
