<?php

/*
 * Alerts the store inbox (the Sender Email in Email Settings)
 * when a customer does something on the site.
 */

namespace App\Services;

use App\Models\Client\ProductReview;
use App\Models\Frontend\Order;
use App\Models\Manage\System\ContactMessage;
use App\Models\Manage\System\SupportTicket;
use App\Models\User;
use App\Services\Concerns\SendsPlatformEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminAlertService
{
    use SendsPlatformEmail;

    public static function register(): void
    {
        // New orders are emailed by OrderEmailService; this covers later changes.
        Order::updated(function ($order) {
            if ($order->wasChanged('payment_status') && in_array($order->payment_status, ['paid', 'failed'], true)) {
                self::alert("Payment {$order->payment_status} - Order {$order->order_code}", [
                    'Total' => number_format((float) $order->total, 2),
                ]);
            }
            if ($order->wasChanged('status') && $order->status === 'cancelled') {
                self::alert("Order cancelled - {$order->order_code}", []);
            }
        });

        ContactMessage::created(fn ($m) => self::alert('New contact message', [
            'From'    => trim($m->first_name . ' ' . $m->last_name) . ' <' . $m->email . '>',
            'Message' => $m->message,
        ]));

        SupportTicket::created(function ($t) {
            // Skip tickets that staff open on a customer's behalf.
            if ((int) $t->user_id === (int) auth()->id()) {
                self::alert("New support ticket #{$t->id}", ['Subject' => $t->subject, 'Message' => $t->message]);
            }
        });

        ProductReview::created(fn ($r) => self::alert('New product review awaiting your attention', [
            'Rating' => $r->rating,
        ]));

        // Storefront sign-ups only: staff created from the admin area have a logged-in creator.
        User::created(function ($u) {
            if (! auth()->check()) {
                self::alert('New customer account', [
                    'Name'  => trim($u->first_name . ' ' . $u->last_name),
                    'Email' => $u->email,
                ]);
            }
        });
    }

    private static function alert(string $subject, array $details): void
    {
        // Wait for the database save to be final, and never break the customer's request.
        DB::afterCommit(function () use ($subject, $details) {
            try {
                $service  = new self();
                $settings = $service->emailSettings();
                $to       = $settings?->mail_from_address;

                if (! $settings?->mail_host || ! $to) {
                    return;
                }

                $service->send($settings, $to, 'Store Admin', $subject, 'emails.system.admin_alert', [
                    'heading' => $subject,
                    'details' => $details,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Admin alert failed', ['subject' => $subject, 'error' => $e->getMessage()]);
            }
        });
    }
}
