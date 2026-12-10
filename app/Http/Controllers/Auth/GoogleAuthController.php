<?php

/* -------------------
   "Continue with Google" for the storefront. One flow serves both
   sign-up and login: a returning Google account signs in, an email that
   already belongs to a customer is linked to it, and anyone new gets a
   customer account with no password (they can set one later, or the
   manual login will walk them through creating one).
------------------- */

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Users\UserRole;
use App\Services\CartMergeService;
use App\Services\DashboardRouter;
use App\Services\GoogleAuthService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    // ---------------
    // Send the visitor to Google
    // ---------------
    public function redirect(Request $request): RedirectResponse
    {
        if (! GoogleAuthService::isEnabled()) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in is not available right now.']);
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        return redirect()->away(app(GoogleAuthService::class)->authUrl($state));
    }

    // ---------------
    // Google sends the visitor back here
    // ---------------
    public function callback(Request $request): RedirectResponse
    {
        if (! GoogleAuthService::isEnabled()) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in is not available right now.']);
        }

        $expected = (string) $request->session()->pull('google_oauth_state', '');

        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in was cancelled.']);
        }

        if ($expected === '' || ! hash_equals($expected, (string) $request->query('state'))) {
            return redirect()->route('login')->withErrors(['email' => 'Your Google sign-in session expired. Please try again.']);
        }

        try {
            $profile = app(GoogleAuthService::class)->profileFromCode((string) $request->query('code'));
        } catch (\Throwable $e) {
            Log::error('Google sign-in failed', ['error' => $e->getMessage()]);

            return redirect()->route('login')->withErrors(['email' => 'We could not complete Google sign-in. Please try again.']);
        }

        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $verified = filter_var($profile['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($email === '' || ! $verified) {
            return redirect()->route('login')->withErrors(['email' => 'Your Google account must have a verified email address.']);
        }

        $googleId = (string) $profile['sub'];

        $user = User::with('role')->where('google_id', $googleId)->first()
            ?? User::with('role')->where('email', $email)->first();

        // ---------------
        // Existing account
        // ---------------
        if ($user) {
            if ($user->status !== 'active') {
                return redirect()->route('login')->withErrors(['email' => 'Your account is not active.']);
            }

            // Admin roles keep their own login (with its verification step).
            if (in_array($user->role?->slug, ['super_admin', 'admin'], true)) {
                return redirect()->route('manage.auth.login')
                    ->withErrors(['email' => 'Admin accounts sign in on the admin login page.']);
            }

            // The email matched but it is tied to a different Google account.
            if ($user->google_id && $user->google_id !== $googleId) {
                return redirect()->route('login')->withErrors(['email' => 'This email is linked to a different Google account.']);
            }

            $updates = [];
            if (! $user->google_id) {
                $updates['google_id'] = $googleId;
            }
            if (! $user->email_verified_at) {
                $updates['email_verified_at'] = now();
            }
            if ($updates) {
                $user->forceFill($updates)->save();
            }
        } else {
            $user = $this->createCustomer($request, $profile, $email, $googleId);
        }

        CartMergeService::merge($user->id);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(app(DashboardRouter::class)->redirectUrlFor($user));
    }

    // ---------------
    // New customer from a Google profile (no password, no phone yet)
    // ---------------
    private function createCustomer(Request $request, array $profile, string $email, string $googleId): User
    {
        $given  = trim((string) ($profile['given_name'] ?? ''));
        $family = trim((string) ($profile['family_name'] ?? ''));
        $full   = trim((string) ($profile['name'] ?? ''));

        $first = $given !== '' ? $given : ($full !== '' ? $full : Str::before($email, '@'));

        $user = DB::transaction(function () use ($first, $family, $email, $googleId) {
            $user = User::create([
                'first_name' => Str::limit($first, 100, ''),
                'last_name'  => $family !== '' ? Str::limit($family, 100, '') : null,
                'email'      => $email,
                'phone'      => null,
                'password'   => null,
            ]);

            $user->forceFill(['google_id' => $googleId, 'email_verified_at' => now()])->save();

            DB::table('su_user_roles')->insert([
                'user_id'    => $user->id,
                'role_id'    => UserRole::where('slug', 'customer')->first()?->id ?? 4,
                'created_at' => now(),
            ]);

            return $user;
        });

        // Attribute referral signup if a valid referral cookie is present
        $referralCookie = $request->cookie('referral_code');
        if ($referralCookie) {
            $referral = \App\Models\Client\ReferralCode::where('code', $referralCookie)
                ->where('is_active', true)
                ->first();

            if ($referral && $referral->user_id !== $user->id) {
                \App\Models\Client\ReferralEvent::firstOrCreate(
                    ['referred_user_id' => $user->id],
                    [
                        'referral_code_id' => $referral->id,
                        'referrer_user_id' => $referral->user_id,
                        'status'           => 'pending',
                        'created_at'       => now(),
                    ]
                );
            }
        }

        event(new Registered($user));

        return $user;
    }
}
