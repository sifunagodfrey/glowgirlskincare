<?php

namespace App\Http\Controllers\Manage\Settings;

use App\Http\Controllers\Controller;
use App\Models\Core\Setting;
use App\Support\ComingSoon;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/* -------------------
   Admin Coming Soon settings - switch the public storefront to a
   "coming soon" page, set the launch date/time and edit its wording.
------------------- */
class ComingSoonController extends Controller
{
    public function index()
    {
        $settings = ComingSoon::settings();

        // Create the secret preview key the first time this page is opened.
        if (! $settings['preview_key']) {
            Setting::put('coming_soon_preview_key', Str::random(32));
            $settings = ComingSoon::settings();
        }

        $storeUrl = rtrim((string) config('app.url'), '/');

        return view('manage.settings.coming-soon.index', [
            'settings'   => $settings,
            'active'     => ComingSoon::active($settings),
            'timezone'   => config('app.timezone'),
            'previewUrl' => $storeUrl . '/?preview=' . $settings['preview_key'],
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'coming_soon_enabled'   => ['nullable', 'boolean'],
            'coming_soon_launch_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'coming_soon_title'     => ['nullable', 'string', 'max:120'],
            'coming_soon_message'   => ['nullable', 'string', 'max:600'],
        ], [
            'coming_soon_launch_at.date_format' => 'Enter the launch date and time using the picker.',
        ]);

        $enabled  = $request->boolean('coming_soon_enabled');
        $launchAt = null;

        if (! empty($validated['coming_soon_launch_at'])) {
            $launchAt = Carbon::createFromFormat('Y-m-d\TH:i', $validated['coming_soon_launch_at'], config('app.timezone'));
        }

        // A launch time that has already passed would open the site straight away.
        if ($enabled && $launchAt && $launchAt->lte(now())) {
            return back()->withInput()->withErrors([
                'coming_soon_launch_at' => 'The launch time is in the past, so the site would open immediately. Pick a future time, or clear the date to keep Coming Soon on until you switch it off.',
            ]);
        }

        Setting::put('coming_soon_enabled', $enabled ? '1' : '0');
        Setting::put('coming_soon_launch_at', $launchAt?->format('Y-m-d H:i:s') ?? '');
        Setting::put('coming_soon_title', trim((string) ($validated['coming_soon_title'] ?? '')));
        Setting::put('coming_soon_message', trim((string) ($validated['coming_soon_message'] ?? '')));

        return redirect()->route('manage.settings.coming-soon.index')
            ->with('success', $enabled
                ? 'Coming Soon is ON. Visitors now see the Coming Soon page.'
                : 'Coming Soon is OFF. The store is open to everyone.');
    }

    // ---------------
    // New secret preview link (the old one stops working)
    // ---------------
    public function regeneratePreviewKey()
    {
        Setting::put('coming_soon_preview_key', Str::random(32));

        return redirect()->route('manage.settings.coming-soon.index')
            ->with('success', 'A new preview link was created. The old link no longer works.');
    }
}
