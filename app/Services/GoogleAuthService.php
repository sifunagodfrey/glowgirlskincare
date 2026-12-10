<?php

/* -------------------
   Google OAuth 2.0 sign-in. Credentials are managed by the admin under
   Settings > Google Sign-In and stored in su_settings (the client secret
   is encrypted). No extra composer package is needed: the code exchange
   and profile lookup use Laravel's HTTP client.
------------------- */

namespace App\Services;

use App\Models\Core\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class GoogleAuthService
{
    private const AUTH_URL     = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL    = 'https://oauth2.googleapis.com/token';
    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    // ---------------
    // Settings access
    // ---------------
    public static function clientId(): ?string
    {
        return Setting::get('google_client_id');
    }

    public static function clientSecret(): ?string
    {
        $stored = Setting::get('google_client_secret');
        if (! $stored) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (\Throwable $e) {
            return null; // APP_KEY changed or value corrupted: treat as not configured
        }
    }

    public static function hasSecret(): bool
    {
        return self::clientSecret() !== null;
    }

    // True only when the admin switched it on AND both credentials exist.
    public static function isEnabled(): bool
    {
        return Setting::get('google_login_enabled', '0') === '1'
            && self::clientId() !== null
            && self::hasSecret();
    }

    public static function redirectUri(): string
    {
        return route('auth.google.callback');
    }

    // ---------------
    // Save credentials. A blank secret keeps the stored one.
    // ---------------
    public static function save(bool $enabled, ?string $clientId, ?string $clientSecret): void
    {
        Setting::put('google_login_enabled', $enabled ? '1' : '0', 'Google sign-in switched on');
        Setting::put('google_client_id', trim((string) $clientId), 'Google OAuth client ID');

        if ($clientSecret !== null && trim($clientSecret) !== '') {
            Setting::put('google_client_secret', Crypt::encryptString(trim($clientSecret)), 'Google OAuth client secret (encrypted)');
        }
    }

    public static function clear(): void
    {
        Setting::put('google_login_enabled', '0');
        Setting::put('google_client_id', '');
        Setting::put('google_client_secret', '');
    }

    // ---------------
    // Step 1: the Google consent-screen URL
    // ---------------
    public function authUrl(string $state): string
    {
        return self::AUTH_URL . '?' . http_build_query([
            'client_id'     => self::clientId(),
            'redirect_uri'  => self::redirectUri(),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'prompt'        => 'select_account',
        ]);
    }

    // ---------------
    // Step 2: swap the code for the person's Google profile.
    // Returns: sub, email, email_verified, given_name, family_name, name.
    // ---------------
    public function profileFromCode(string $code): array
    {
        $token = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
            'code'          => $code,
            'client_id'     => self::clientId(),
            'client_secret' => self::clientSecret(),
            'redirect_uri'  => self::redirectUri(),
            'grant_type'    => 'authorization_code',
        ]);

        if (! $token->successful() || ! $token->json('access_token')) {
            throw new \RuntimeException('Google token exchange failed: ' . $token->body());
        }

        $profile = Http::withToken($token->json('access_token'))->timeout(15)->get(self::USERINFO_URL);

        if (! $profile->successful() || ! $profile->json('sub')) {
            throw new \RuntimeException('Google profile lookup failed: ' . $profile->body());
        }

        return $profile->json();
    }
}
