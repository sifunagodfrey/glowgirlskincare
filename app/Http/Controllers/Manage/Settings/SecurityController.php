<?php

/* -------------------
   Admin login security settings - choose how customers verify their
   sign-in: no second factor, or a code by email.
------------------- */

namespace App\Http\Controllers\Manage\Settings;

use App\Http\Controllers\Controller;
use App\Models\Core\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SecurityController extends Controller
{
    // ---------------
    // Settings form
    // ---------------
    public function index(): View
    {
        $method    = Setting::get('login_2fa_method', 'none') ?? 'none';
        $signup    = Setting::get('signup_verification', 'none') ?? 'none';

        return view('manage.settings.security.index', compact('method', 'signup'));
    }

    // ---------------
    // Persist the selected method
    // ---------------
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'login_2fa_method'    => 'required|in:none,email',
            'signup_verification' => 'required|in:none,email',
        ]);

        Setting::put(
            'login_2fa_method',
            $request->input('login_2fa_method'),
            'Customer login verification: none or email'
        );

        Setting::put(
            'signup_verification',
            $request->input('signup_verification'),
            'New account verification: none or email'
        );

        return redirect()->route('manage.settings.security.index')
            ->with('success', 'Login security settings saved.');
    }
}
