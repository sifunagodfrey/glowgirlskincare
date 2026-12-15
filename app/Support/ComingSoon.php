<?php

namespace App\Support;

use App\Models\Core\Setting;
use Carbon\Carbon;

/**
 * Reads the Coming Soon settings saved from Admin > Settings > Coming Soon.
 *
 * Coming Soon is "active" only while it is switched on AND the launch time
 * (if one is set) has not passed yet. When the launch time arrives the
 * storefront opens automatically - no one needs to switch anything off.
 */
class ComingSoon
{
    public const DEFAULT_TITLE   = 'Something glowing is on its way';
    public const DEFAULT_MESSAGE = 'We are putting the finishing touches on our new online store. Leave your email and be the first to know when we open.';

    public static function settings(): array
    {
        try {
            $all = Setting::allCached();
        } catch (\Throwable $e) {
            $all = [];
        }

        $get = fn (string $key, ?string $default = null) =>
            isset($all[$key]) && trim((string) $all[$key]) !== '' ? trim((string) $all[$key]) : $default;

        $launchAt = null;
        if ($raw = $get('coming_soon_launch_at')) {
            try {
                $launchAt = Carbon::parse($raw, config('app.timezone'));
            } catch (\Throwable $e) {
                $launchAt = null;
            }
        }

        return [
            'enabled'     => $get('coming_soon_enabled') === '1',
            'launch_at'   => $launchAt,
            'title'       => $get('coming_soon_title', self::DEFAULT_TITLE),
            'message'     => $get('coming_soon_message', self::DEFAULT_MESSAGE),
            'preview_key' => $get('coming_soon_preview_key'),
        ];
    }

    public static function active(?array $settings = null): bool
    {
        $settings ??= self::settings();

        if (! $settings['enabled']) {
            return false;
        }

        return $settings['launch_at'] === null || now()->lt($settings['launch_at']);
    }
}
