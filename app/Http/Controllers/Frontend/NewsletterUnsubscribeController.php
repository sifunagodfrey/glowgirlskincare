<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Manage\System\NewsletterSubscriber;
use Illuminate\Http\Request;

final class NewsletterUnsubscribeController extends Controller
{
    public function __invoke(Request $request, NewsletterSubscriber $subscriber)
    {
        if ($request->isMethod('post')) {
            NewsletterSubscriber::whereKey($subscriber->getKey())
                ->whereNull('unsubscribed_at')
                ->update(['unsubscribed_at' => now()]);

            return response()->view('frontend.newsletter.unsubscribe', ['unsubscribed' => true])
                ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
        }

        return response()->view('frontend.newsletter.unsubscribe', ['unsubscribed' => $subscriber->unsubscribed_at !== null])
            ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }
}
