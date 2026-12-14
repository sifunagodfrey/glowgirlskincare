<?php

/* -------------------
   Setting model mapped to su_settings. Key-value store for site-wide
   configuration such as contact details, social media links and the
   referral program options. Includes cached helpers for reads.
------------------- */

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $table = 'su_settings';

    public $timestamps = false;

    protected $fillable = [
        'setting_key',
        'setting_value',
        'description',
    ];

    // ---------------
    // Read one setting value (cached)
    // ---------------
    public static function get(string $key, ?string $default = null): ?string
    {
        $all = static::allCached();

        return array_key_exists($key, $all) && $all[$key] !== '' ? $all[$key] : $default;
    }

    // ---------------
    // Write one setting value and refresh the cache
    // ---------------
    public static function put(string $key, ?string $value, ?string $description = null): void
    {
        static::updateOrCreate(
            ['setting_key' => $key],
            ['setting_value' => $value ?? ''] + ($description ? ['description' => $description] : [])
        );

        Cache::forget('site_settings_all');
    }

    // ---------------
    // All settings as [key => value], cached for 10 minutes
    // ---------------
    public static function allCached(): array
    {
        return Cache::remember('site_settings_all', 600, function () {
            return static::pluck('setting_value', 'setting_key')->toArray();
        });
    }

    // ---------------
    // Public site contact and social values with safe fallbacks,
    // shared with every frontend view by the view composer.
    // ---------------
    public static function businessLocationSettings(?array $settings = null): array
    {
        $settings ??= static::allCached();
        $legacyAddresses = preg_split('/\R+/', trim((string) ($settings['contact_address'] ?? '')), 2, PREG_SPLIT_NO_EMPTY);
        $defaults = [
            'contact_location_1_address' => $legacyAddresses[0] ?? 'Njengi House, Ground Floor, Shop No. 20, opposite Quickmart Odeon, Tom Mboya Street, Nairobi',
            'contact_location_1_map' => $settings['contact_map_query'] ?? '',
            'contact_location_2_address' => $legacyAddresses[1] ?? 'Corner House, Fourth Floor, Shop No. A1, Kimathi Street, Nairobi',
            'contact_location_2_map' => '',
        ];

        return array_map(
            fn ($value) => trim((string) $value),
            array_replace($defaults, array_intersect_key($settings, $defaults)),
        );
    }

    public static function siteContact(): array
    {
        $all = static::allCached();

        $value = fn (string $key) => isset($all[$key]) && trim((string) $all[$key]) !== ''
            ? trim((string) $all[$key])
            : null;

        $whatsappDigits = static::normalizeWhatsappNumber($value('contact_whatsapp'));

        $locationSettings = static::businessLocationSettings($all);
        $locations = [];

        foreach ([1, 2] as $number) {
            $address = $locationSettings["contact_location_{$number}_address"];
            if ($address === '') {
                continue;
            }

            [$embed, $directions] = static::resolveMap($locationSettings["contact_location_{$number}_map"]);
            [$addressEmbed, $addressDirections] = static::resolveMap($address);

            $locations[] = [
                'label' => "Business Location {$number}",
                'address' => $address,
                'map_embed_url' => $embed ?? $addressEmbed,
                'map_link' => $directions ?? $addressDirections,
            ];
        }

        return [
            'email'        => $value('contact_email'),
            'phone'        => $value('contact_phone'),
            'phone_href'   => 'tel:' . preg_replace('/[^0-9+]/', '', (string) ($value('contact_phone') ?? '')),
            'phone_alt'      => $value('contact_phone_alt'),
            'phone_alt_href' => 'tel:' . preg_replace('/[^0-9+]/', '', (string) ($value('contact_phone_alt') ?? '')),
            'whatsapp'     => $whatsappDigits ?: null,
            'whatsapp_url' => $whatsappDigits ? 'https://wa.me/' . $whatsappDigits : null,
            // Readable form of the number for showing next to the icon.
            'whatsapp_display' => static::formatWhatsappDisplay($whatsappDigits ?: null, $value('contact_whatsapp')),
            'locations'    => $locations,
            'map_embed_url' => $locations[0]['map_embed_url'] ?? null,
            'map_link'      => $locations[0]['map_link'] ?? null,
            'address'       => $locations === [] ? null : implode("\n", array_column($locations, 'address')),
            'socials'      => array_filter([
                'facebook'  => $value('social_facebook'),
                'instagram' => $value('social_instagram'),
                'twitter'   => $value('social_twitter'),
                'tiktok'    => $value('social_tiktok'),
                'youtube'   => $value('social_youtube'),
                'linkedin'  => $value('social_linkedin'),
            ]),
        ];
    }

    // Kenyan numbers read as "+254 720 002 214"; anything else is shown as typed.
    public static function formatWhatsappDisplay(?string $digits, ?string $typed): ?string
    {
        if ($digits && preg_match('/^254(\d{3})(\d{3})(\d{3})$/', $digits, $m)) {
            return '+254 ' . $m[1] . ' ' . $m[2] . ' ' . $m[3];
        }

        return $typed;
    }

    // ---------------
    // Google Maps for the Contact page. Keyless, nothing to sign up for.
    //
    // Admin > Settings > Contact > Map Location accepts any of:
    //   1. Google's "Embed a map" code  (<iframe src="https://www.google.com/maps/embed?pb=..."></iframe>)
    //   2. Just the embed link inside it (https://www.google.com/maps/embed?pb=...)
    //   3. A normal long Google Maps link (.../maps/place/Name/@-1.28,36.82,17z or ...?q=...)
    //   4. Plain text: a place name, an address or "lat,lng"
    // Short share links (maps.app.goo.gl) are expanded to a long link when the
    // admin saves the setting (see ContactController), so by the time they get
    // here they are form 3. An unexpanded short link returns null (no map).
    // Returns [embedUrl, directionsLink]; both null when nothing usable.
    // ---------------
    public static function resolveMap(?string $input): array
    {
        $input = trim((string) $input);
        if ($input === '') {
            return [null, null];
        }

        // Pasted <iframe ...> code -> take its src
        if (stripos($input, '<iframe') !== false) {
            if (! preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $input, $m)) {
                return [null, null];
            }
            $input = trim(html_entity_decode($m[1], ENT_QUOTES));
        }

        // Plain text location
        if (! preg_match('#^https?://#i', $input)) {
            return [
                'https://www.google.com/maps?q=' . rawurlencode($input) . '&output=embed',
                'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($input),
            ];
        }

        $parts = parse_url($input);
        $host  = strtolower($parts['host'] ?? '');
        $path  = $parts['path'] ?? '';

        // Only Google Maps links (google.com, google.co.ke, maps.google.com ...)
        if (! preg_match('/^(www\.|maps\.)?google\.[a-z.]+$/', $host)) {
            return [null, null];
        }

        // Official embed link - use as is (always over https)
        if (str_starts_with($path, '/maps/embed')) {
            return [preg_replace('#^http://#i', 'https://', $input), null];
        }

        // Long Google Maps link -> work out the location it points at
        parse_str($parts['query'] ?? '', $q);
        $query = null;
        if (! empty($q['q']) && is_string($q['q'])) {
            $query = $q['q'];
        } elseif (! empty($q['query']) && is_string($q['query'])) {
            $query = $q['query'];
        } elseif (preg_match('#@(-?\d+\.\d+),(-?\d+\.\d+)#', $path, $m)) {
            $query = $m[1] . ',' . $m[2];
        } elseif (preg_match('#/maps/place/([^/@]+)#', $path, $m)) {
            $query = urldecode(str_replace('+', ' ', $m[1]));
        }

        if (! $query) {
            return [null, null];
        }

        return [
            'https://www.google.com/maps?q=' . rawurlencode($query) . '&output=embed',
            'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query),
        ];
    }

    public static function mapEmbedUrl(?string $location): ?string
    {
        return static::resolveMap($location)[0];
    }

    // "Get directions" link that matches the embed (null for a raw embed link).
    public static function mapLink(?string $location): ?string
    {
        return static::resolveMap($location)[1];
    }

    // ---------------
    // wa.me only accepts the full international number (e.g. 254758821800).
    // Admins often type it the local way (0758 821 800 or 758821800), which
    // produces a dead link, so convert Kenyan local formats to 254... here.
    // ---------------
    public static function normalizeWhatsappNumber(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            $digits = '254' . substr($digits, 1);
        } elseif (strlen($digits) === 9 && preg_match('/^[17]/', $digits)) {
            $digits = '254' . $digits;
        }

        return $digits !== '' ? $digits : null;
    }

    // ---------------
    // The ONE place every "Order on WhatsApp" link is built from.
    // The number always comes from Admin > Settings > Contact (su_settings,
    // key contact_whatsapp). Returns null when no number is configured so
    // callers can hide the button instead of rendering a dead link.
    // ---------------
    public static function whatsappLink(string $message = ''): ?string
    {
        $number = static::siteContact()['whatsapp'] ?? null;
        if (! $number) {
            return null;
        }

        return 'https://wa.me/' . $number . ($message !== '' ? '?text=' . rawurlencode($message) : '');
    }

    // ---------------
    // Site identity, uploaded artwork and theme colours.
    // Every layout receives this array as $branding.
    // ---------------
    public static function brandAsset(string $filename): string
    {
        $documentRoot = request()->server('DOCUMENT_ROOT');
        $servedFromPublic = ! $documentRoot || realpath($documentRoot) === realpath(public_path());

        return $servedFromPublic
            ? asset('images/' . $filename)
            : url('public/images/' . $filename);
    }

    public static function fallbackBranding(): array
    {
        $wordmark = static::brandAsset('glowgirl-wordmark.png');
        $icon = static::brandAsset('glowgirl-icon.png');

        return [
            'site_name' => 'Glowgirl Skincare Kenya',
            'logo_main' => $wordmark,
            'logo_white' => static::brandAsset('glowgirl-wordmark-light.png'),
            'logo_dark' => $wordmark,
            'site_icon' => $icon,
            'apple_touch_icon' => $icon,
            'share_image' => static::brandAsset('glowgirl-share.jpg'),
            'primary_color' => '#D4AF37',
            'secondary_color' => '#F5E9D6',
            'tertiary_color' => '#292218',
            'background_color' => '#FDFBF6',
            'homepage_background_color' => '#FDFBF6',
            'topbar_background_color' => '#F8EFE1',
        ];
    }

    public static function brandSurfaceText(string $hex): string
    {
        $channels = array_map(function (string $channel): float {
            $value = hexdec($channel) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

        return $luminance > 0.179 ? '#000000' : '#FFFFFF';
    }

    public static function siteBranding(): array
    {
        $all = static::allCached();
        $branding = static::fallbackBranding();

        foreach ($branding as $key => $fallback) {
            $value = trim((string) ($all[$key] ?? ''));
            if ($value === '') {
                continue;
            }

            if (str_ends_with($key, '_color')) {
                $branding[$key] = preg_match('/^#[0-9a-f]{6}$/iD', $value) ? $value : $fallback;
            } elseif ($key === 'site_name') {
                $branding[$key] = $value;
            } else {
                $branding[$key] = url($value);
            }
        }

        return $branding;
    }
}
