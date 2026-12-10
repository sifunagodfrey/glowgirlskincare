<?php

/*
   Handles account registration for the storefront: the signup form,
   optional OTP verification by email, and creation of the
   customer account and its default role.
*/

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Core\Setting;
use App\Models\User;
use App\Models\Users\UserRole;
use App\Services\CartMergeService;
use App\Services\ClientEmailService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    // ---------------
    // Show Registration Page
    // ---------------
    public function create(): View
    {
        return view('auth.register');
    }

    // ---------------
    // Handle Registration Form - save to pending, send OTP, redirect to verify
    // ---------------
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['nullable', 'string', 'max:100'],
            'email'      => ['required', 'string', 'lowercase', 'email', 'max:150', 'unique:su_users,email'],
            'phone'      => ['required', 'string', 'max:15', 'regex:/^\+?[0-9 ]{9,15}$/'],
            'password'   => ['required', 'confirmed', 'min:6'],
        ]);

        // ---------------
        // Signup verification method - configured by the admin under
        // Settings > Login Security. Default: none (no OTP, no email).
        // ---------------
        $method = Setting::get('signup_verification', 'none') ?? 'none';

        if ($method !== 'email') {
            return $this->createVerifiedUser($request);
        }

        // ---------------
        // Clear any previous pending attempt for this email
        // ---------------
        DB::table('su_pending_users')->where('email', $request->email)->delete();

        $otp = random_int(100000, 999999);

        DB::table('su_pending_users')->insert([
            'first_name'          => $request->input('first_name'),
            'last_name'           => $request->input('last_name'),
            'email'               => $request->input('email'),
            'phone'               => self::normalizePhone($request->input('phone')) ?? $request->input('phone'),
            'password_hash'       => bcrypt($request->input('password')),
            'verification_code'   => $otp,
            'expires_at'          => now()->addMinutes(15),
            'resend_available_at' => now()->addMinutes(2),
            'ip_address'          => $request->ip(),
            'user_agent'          => $request->userAgent(),
            'created_at'          => now(),
        ]);

        $emailSent = false;

        // ---------------
        // Email delivery of the verification code
        // ---------------
        try {
            (new ClientEmailService)->sendRegistrationOtp(
                $request->input('email'),
                $request->input('first_name'),
                $otp
            );
            $emailSent = true;
        } catch (\Throwable $e) {
            Log::error('Registration OTP email failed', ['error' => $e->getMessage()]);
        }

        // ---------------
        // If the code could not be emailed, do not strand the customer:
        // create the account directly instead of erroring out.
        // ---------------
        if (! $emailSent) {
            DB::table('su_pending_users')->where('email', $request->input('email'))->delete();

            return $this->createVerifiedUser($request);
        }

        $request->session()->put('registration_email', $request->input('email'));

        return redirect()->route('register.verify');
    }

    // ---------------
    // Normalise a Kenyan phone number to +254XXXXXXXXX where possible
    // ---------------
    private static function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($digits, '254') && strlen($digits) === 12) {
            return '+' . $digits;
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '+254' . substr($digits, 1);
        }
        if ((str_starts_with($digits, '7') || str_starts_with($digits, '1')) && strlen($digits) === 9) {
            return '+254' . $digits;
        }

        return strlen($digits) >= 9 ? '+' . $digits : null;
    }

    // ---------------
    // Create the customer account directly (no OTP step). Used when the
    // admin has signup verification turned off, and as a graceful fallback
    // when no verification channel is available. Mirrors verify().
    // ---------------
    private function createVerifiedUser(Request $request): RedirectResponse
    {
        $defaultRole = UserRole::where('slug', 'customer')->first();

        $user = User::create([
            'first_name' => $request->input('first_name'),
            'last_name'  => $request->input('last_name'),
            'email'      => $request->input('email'),
            'phone'      => self::normalizePhone($request->input('phone')) ?? $request->input('phone'),
            'password'   => bcrypt($request->input('password')),
        ]);

        DB::table('su_user_roles')->insert([
            'user_id'    => $user->id,
            'role_id'    => $defaultRole?->id ?? 4,
            'created_at' => now(),
        ]);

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

        Auth::login($user);
        CartMergeService::merge($user->id);

        return redirect()->route('client.dashboard');
    }

    // ---------------
    // Show OTP Verification Page
    // ---------------
    public function showVerify(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('registration_email')) {
            return redirect()->route('register');
        }

        return view('auth.verify-registration', [
            'email' => $request->session()->get('registration_email'),
        ]);
    }

    // ---------------
    // Handle OTP Verification - create account on success
    // ---------------
    public function verify(Request $request): RedirectResponse
    {
        $email = $request->session()->get('registration_email');

        if (! $email) {
            return redirect()->route('register');
        }

        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $pending = DB::table('su_pending_users')
            ->where('email', $email)
            ->where('verification_code', $request->input('code'))
            ->first();

        if (! $pending) {
            return back()->withErrors(['code' => 'Invalid verification code. Please check and try again.']);
        }

        if (now()->isAfter($pending->expires_at)) {
            return back()->withErrors(['code' => 'This code has expired. Please start registration again.']);
        }

        // ---------------
        // Resolve default customer role (slug: customer, fallback id: 4)
        // ---------------
        $defaultRole = UserRole::where('slug', 'customer')->first();

        $user = User::create([
            'first_name' => $pending->first_name,
            'last_name'  => $pending->last_name,
            'email'      => $pending->email,
            'phone'      => $pending->phone,
            'password'   => $pending->password_hash,
        ]);

        DB::table('su_user_roles')->insert([
            'user_id'    => $user->id,
            'role_id'    => $defaultRole?->id ?? 4,
            'created_at' => now(),
        ]);

        // ---------------
        // Attribute referral signup if a valid referral cookie is present
        // ---------------
        $referralCookie = request()->cookie('referral_code');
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

        DB::table('su_pending_users')->where('id', $pending->id)->delete();

        $request->session()->forget('registration_email');

        event(new Registered($user));

        Auth::login($user);
        CartMergeService::merge($user->id);

        return redirect()->route('client.dashboard');
    }
}
