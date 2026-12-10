<?php

/* -------------------
   Admin Google sign-in settings - switch Google login on or off and
   store the OAuth client ID and secret in the database. The credentials
   can be typed in or uploaded as the JSON file downloaded from Google
   Cloud Console. The secret is stored encrypted and never shown again.
------------------- */

namespace App\Http\Controllers\Manage\Settings;

use App\Http\Controllers\Controller;
use App\Services\GoogleAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoogleController extends Controller
{
    // ---------------
    // Settings form
    // ---------------
    public function index(): View
    {
        return view('manage.settings.google.index', [
            'enabled'     => \App\Models\Core\Setting::get('google_login_enabled', '0') === '1',
            'clientId'    => GoogleAuthService::clientId(),
            'hasSecret'   => GoogleAuthService::hasSecret(),
            'redirectUri' => GoogleAuthService::redirectUri(),
        ]);
    }

    // ---------------
    // Persist settings
    // ---------------
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled'          => 'nullable|boolean',
            'client_id'        => 'nullable|string|max:255',
            'client_secret'    => 'nullable|string|max:255',
            'credentials_file' => 'nullable|file|mimes:json,txt|max:64',
        ]);

        $clientId = $data['client_id'] ?? null;
        $secret   = $data['client_secret'] ?? null;

        // An uploaded Google credentials file wins over typed values.
        if ($request->hasFile('credentials_file')) {
            $json = json_decode((string) file_get_contents($request->file('credentials_file')->getRealPath()), true);
            $block = is_array($json) ? ($json['web'] ?? $json['installed'] ?? null) : null;

            if (! is_array($block) || empty($block['client_id']) || empty($block['client_secret'])) {
                return back()->withInput()->withErrors([
                    'credentials_file' => 'This does not look like a Google OAuth client file. Download the JSON from Credentials > your OAuth client.',
                ]);
            }

            $clientId = $block['client_id'];
            $secret   = $block['client_secret'];
        }

        $enabled = $request->boolean('enabled');

        $hasId     = filled($clientId) || filled(GoogleAuthService::clientId());
        $hasSecret = filled($secret) || GoogleAuthService::hasSecret();

        if ($enabled && (! $hasId || ! $hasSecret)) {
            return back()->withInput()->withErrors([
                'client_id' => 'Add the Client ID and Client Secret before switching Google sign-in on.',
            ]);
        }

        GoogleAuthService::save($enabled, filled($clientId) ? $clientId : GoogleAuthService::clientId(), $secret);

        return redirect()->route('manage.settings.google.index')
            ->with('success', $enabled ? 'Google sign-in is on.' : 'Google settings saved. Google sign-in is off.');
    }

    // ---------------
    // Remove the stored credentials and switch Google sign-in off
    // ---------------
    public function clear(): RedirectResponse
    {
        GoogleAuthService::clear();

        return redirect()->route('manage.settings.google.index')
            ->with('success', 'Google credentials removed.');
    }
}
