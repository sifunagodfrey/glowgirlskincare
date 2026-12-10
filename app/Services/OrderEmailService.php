<?php

/*
 * Order lifecycle emails: new order confirmation, payment success
 * or failure, and order/payment/shipping status update notices.
 */

namespace App\Services;

use App\Models\Frontend\Order as FrontendOrder;
use App\Models\Manage\Ecommerce\Order as AdminOrder;
use App\Services\Concerns\SendsPlatformEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderEmailService
{
    use SendsPlatformEmail;

    // ---------------
    // Resolve county and location names for an order's shipping address.
    // Works with both Frontend\Order and Manage\Ecommerce\Order.
    // ---------------
    private function resolveShippingNames($order): array
    {
        $county   = DB::table('su_counties')->find($order->shipping_county_id);
        $location = DB::table('su_towns')->find($order->shipping_town_id);

        return [
            'countyName'   => $county?->name ?? '-',
            'locationName' => $location?->name ?? '-',
        ];
    }

    // ---------------
    // New order placed: confirmation email to the client.
    // Accepts both Frontend\Order and Manage\Ecommerce\Order.
    // ---------------
    public function sendNewOrderToClient($order): void
    {
        $settings = $this->emailSettings();

        if (! $settings?->mail_host) {
            Log::warning('OrderEmailService: no email settings found in su_email_settings.');
            return;
        }

        $order->loadMissing(['user', 'items']);

        $user = $order->user;
        if (! $user) return;

        $this->send(
            $settings,
            $user->email,
            trim($user->first_name . ' ' . $user->last_name),
            'Order Placed - ' . $order->order_code,
            'emails.client.new_order_placement',
            array_merge(
                ['order' => $order],
                $this->resolveShippingNames($order)
            )
        );
    }

    // ---------------
    // New order placed: notify administrators by email and dashboard message.
    // ---------------
    public function sendNewOrderToAdmins($order): void
    {
        $order->loadMissing(['user', 'items']);

        $shippingNames = $this->resolveShippingNames($order);
        $deliveryAddress = implode(', ', array_filter([
            $shippingNames['locationName'] !== '-' ? $shippingNames['locationName'] : null,
            $shippingNames['countyName'] !== '-' ? $shippingNames['countyName'] : null,
            trim((string) $order->shipping_street_address) ?: null,
        ]));

        // Create one broadcast notification for the admin message centre.
        try {
            DB::table('su_system_messages')->insert([
                'sender_id'    => auth()->id(),
                'recipient_id' => null,
                'subject'      => 'New Order Received - ' . $order->order_code,
                'message'      => 'A new order has been placed by '
                    . ($order->user ? trim($order->user->first_name . ' ' . $order->user->last_name) : 'a customer')
                    . '. Delivery address: ' . ($deliveryAddress ?: 'Not provided') . '.',
                'related_url'  => route('manage.ecommerce.orders.show', $order->id),
                'is_read'      => 0,
                'created_at'   => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('OrderEmailService: admin order notification could not be created.', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
        }

        // Email all active administrators and super administrators.
        $settings = $this->emailSettings();
        if (! $settings?->mail_host) {
            Log::warning('OrderEmailService: no email settings found; admin order emails were skipped.');
            return;
        }

        $admins = DB::table('su_users as u')
            ->join('su_user_roles as ur', 'ur.user_id', '=', 'u.id')
            ->join('su_roles as r', 'r.id', '=', 'ur.role_id')
            ->whereIn('r.slug', ['super_admin', 'admin'])
            ->whereNull('u.deleted_at')
            ->whereNotNull('u.email')
            ->where('u.email', '!=', '')
            ->select('u.id', 'u.first_name', 'u.last_name', 'u.email')
            ->distinct()
            ->get();

        foreach ($admins as $admin) {
            try {
                $this->send(
                    $settings,
                    $admin->email,
                    trim($admin->first_name . ' ' . $admin->last_name) ?: $admin->email,
                    'New Order Received - ' . $order->order_code,
                    'emails.system.new_order_received',
                    array_merge([
                        'order'     => $order,
                        'adminName' => trim($admin->first_name . ' ' . $admin->last_name) ?: 'Admin',
                    ], $shippingNames)
                );
            } catch (\Throwable $e) {
                Log::warning('OrderEmailService: admin order email failed.', [
                    'order_id' => $order->id,
                    'admin_id' => $admin->id,
                    'email'    => $admin->email,
                    'error'    => $e->getMessage(),
                ]);
            }
        }
    }

    // ---------------
    // Payment confirmed: success email to the client.
    // ---------------
    public function sendPaymentSuccessToClient($order): void
    {
        $settings = $this->emailSettings();

        if (! $settings?->mail_host) {
            Log::warning('OrderEmailService: no email settings found in su_email_settings.');
            return;
        }

        $order->loadMissing(['user', 'items']);

        $user = $order->user;
        if (! $user) return;

        $this->send(
            $settings,
            $user->email,
            trim($user->first_name . ' ' . $user->last_name),
            'Payment Confirmed - Order ' . $order->order_code,
            'emails.client.order_payment_success',
            array_merge(
                ['order' => $order],
                $this->resolveShippingNames($order)
            )
        );
    }

    // ---------------
    // Payment failed: notification email to the client.
    // ---------------
    public function sendPaymentFailedToClient($order, string $reason = ''): void
    {
        $settings = $this->emailSettings();

        if (! $settings?->mail_host) {
            Log::warning('OrderEmailService: no email settings found in su_email_settings.');
            return;
        }

        $order->loadMissing(['user', 'items']);

        $user = $order->user;
        if (! $user) return;

        $this->send(
            $settings,
            $user->email,
            trim($user->first_name . ' ' . $user->last_name),
            'Payment Failed - Order ' . $order->order_code,
            'emails.client.order_payment_failed',
            array_merge(
                [
                    'order'  => $order,
                    'reason' => $reason ?: 'The payment could not be completed.',
                ],
                $this->resolveShippingNames($order)
            )
        );
    }

    // ---------------
    // Order update notification: sent to the customer.
    // Triggered when admin or seller changes order, payment, or shipping status.
    // Accepts both Frontend\Order and Manage\Ecommerce\Order.
    // ---------------
    public function sendOrderUpdateEmails($order, array $oldStatuses, array $newStatuses, string $updatedBy = 'admin'): void
    {
        $settings = $this->emailSettings();
        if (! $settings?->mail_host) {
            Log::warning('OrderEmailService: no email settings, cannot send order update emails.');
            return;
        }

        // Compute only the fields that actually changed
        $changes = [];
        $fieldLabels = [
            'status'          => 'Order Status',
            'payment_status'  => 'Payment Status',
            'shipping_status' => 'Shipping Status',
        ];

        foreach ($fieldLabels as $field => $label) {
            $old = $oldStatuses[$field] ?? null;
            $new = $newStatuses[$field] ?? null;
            if ($old !== $new) {
                $changes[$label] = [
                    'old' => ucwords(str_replace('_', ' ', $old ?? '-')),
                    'new' => ucwords(str_replace('_', ' ', $new ?? '-')),
                ];
            }
        }

        if (empty($changes)) {
            return; // nothing changed
        }

        $order->loadMissing(['user', 'items']);

        // -------------------
        // 1. Email to customer
        // -------------------
        $customer = $order->user;
        if ($customer) {
            try {
                $this->send(
                    $settings,
                    $customer->email,
                    trim($customer->first_name . ' ' . $customer->last_name),
                    'Order Updated - ' . $order->order_code,
                    'emails.client.order_updated',
                    array_merge(
                        ['order' => $order, 'changes' => $changes, 'updatedBy' => $updatedBy],
                        $this->resolveShippingNames($order)
                    )
                );
            } catch (\Throwable $e) {
                Log::warning('Failed to send order update email to customer', [
                    'order_id' => $order->id,
                    'email'    => $customer->email,
                    'error'    => $e->getMessage(),
                ]);
            }
        }

    }
}
