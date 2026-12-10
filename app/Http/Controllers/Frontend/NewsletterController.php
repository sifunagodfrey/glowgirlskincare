<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Manage\System\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class NewsletterController extends Controller
{
    // -------------------
    // SUBSCRIBE - used by the pop-up (JSON) and the footer form (redirect)
    // -------------------
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'email'      => ['required', 'email', 'max:150'],
            'first_name' => ['nullable', 'string', 'max:80'],
            'last_name'  => ['nullable', 'string', 'max:80'],
            'optin'      => ['nullable', 'in:yes,no'],
            'source'     => ['nullable', 'in:popup,footer'],
            // The pop-up must send the consent tick; the footer form enforces it in the browser.
            'consent'    => ['accepted_if:source,popup'],
        ], [
            'email.required'      => 'Please enter your email address.',
            'email.email'         => 'Please enter a valid email address.',
            'consent.accepted_if' => 'Please confirm you agree to receive emails and are 16 or older.',
        ]);

        $email = strtolower(trim($data['email']));

        // ---------------
        // Create the subscriber, or re-activate one who unsubscribed earlier
        // ---------------
        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $email]);

        $alreadyActive = $subscriber->exists && $subscriber->unsubscribed_at === null;

        if (! $alreadyActive) {
            $subscriber->subscribed_at   = now();
            $subscriber->unsubscribed_at = null;
        }

        // The footer form has no opt-in question; ticking its consent box counts as a yes.
        $subscriber->receive_promotions = ($data['optin'] ?? 'yes') === 'yes';

        // First and last name are only saved when those columns exist (see the optional migration).
        if (Schema::hasColumns($subscriber->getTable(), ['first_name', 'last_name'])) {
            if (! empty($data['first_name'])) {
                $subscriber->first_name = trim($data['first_name']);
            }
            if (! empty($data['last_name'])) {
                $subscriber->last_name = trim($data['last_name']);
            }
        }

        $subscriber->save();

        $message = $alreadyActive
            ? 'You are already on our list. Your preferences have been updated.'
            : 'Thanks for subscribing! Watch your inbox for our next offer.';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->back()->with('success', $message);
    }
}
