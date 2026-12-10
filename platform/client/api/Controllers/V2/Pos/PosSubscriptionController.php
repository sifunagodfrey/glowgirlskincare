<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Pos;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\PosPlan;
use Isokoni\Api\Models\PosSubscription;
use Isokoni\Api\Core\Services\MpesaService;

/**
 * --------------------------------------------------------------------------
 * PosSubscriptionController
 * --------------------------------------------------------------------------
 *
 * Manages vendor POS plan selection and subscription payments.
 *
 * Routes (auth middleware required):
 *   GET  /api/pos/plans                      → plans()        list available plans
 *   GET  /api/pos/subscriptions              → index()        subscription history
 *   POST /api/pos/subscriptions/pay/mpesa    → payMpesa()     initiate M-Pesa
 *   GET  /api/pos/subscriptions/status       → status()       poll payment status
 *
 * Payment Flow (M-Pesa):
 *   1. Vendor selects plan on POS or vendor app
 *   2. POST /pos/subscriptions/pay/mpesa → STK push sent to phone
 *   3. Reference stored in isk_pos_subscriptions.mpesa_checkout_request_id
 *   4. M-Pesa webhook fires → PosSubscription::activate() called
 *   5. Subscription status → active, started_at/expires_at set
 *   6. POS app polls GET /pos/subscriptions/status or re-fetches
 *      GET /pos/auth/subscription
 *
 * Webhook Extension:
 *   See Webhooks/PaymentWebhookController.php — must check
 *   isk_pos_subscriptions by mpesa_checkout_request_id after handling
 *   regular orders and wallet top-ups.
 *
 * Related Models:  PosPlan.php, PosSubscription.php, Vendor.php
 * Related Tables:  isk_pos_plans, isk_pos_subscriptions,
 *                  isk_pos_subscription_payments, isk_vendors
 *
 */
class PosSubscriptionController
{
    private PDO $pdo;
    private PosPlan $plan;
    private PosSubscription $subscription;
    private Vendor $vendor;

    public function __construct(PDO $pdo)
    {
        $this->pdo          = $pdo;
        $this->plan         = new PosPlan($pdo);
        $this->subscription = new PosSubscription($pdo);
        $this->vendor       = new Vendor($pdo);
    }

    // ==========================================================
    // LIST AVAILABLE PLANS
    // GET /pos/plans  [auth]
    // ==========================================================

    public function plans(array $request): string
    {
        try {

            $plans = $this->plan->getAll();

            return Response::success('POS plans fetched.', [
                'plans' => $plans,
                'count' => count($plans),
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch plans.');
        }
    }

    // ==========================================================
    // SUBSCRIPTION HISTORY
    // GET /pos/subscriptions  [auth]
    // ==========================================================

    public function index(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $history = $this->subscription->getHistory($vendor['id']);

            return Response::success('Subscription history fetched.', [
                'subscriptions' => $history,
                'total'         => count($history),
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch subscription history.');
        }
    }

    // ==========================================================
    // INITIATE M-PESA PAYMENT FOR POS SUBSCRIPTION
    // POST /pos/subscriptions/pay/mpesa  [auth]
    // ==========================================================

    /**
     * Initiates M-Pesa STK push for a POS plan subscription.
     *
     * Request body:
     *   plan_id  (int, required)   → ID of the isk_pos_plans to subscribe to
     *   phone    (string, required) → M-Pesa phone number
     *
     * Success response:
     *   { checkout_request_id, subscription_id (license key), amount, plan_name, phone }
     *
     * The M-Pesa webhook will activate the subscription on callback.
     */
    public function payMpesa(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            // -------------------
            // Validate
            // -------------------

            $validation = Validator::validate($body, [
                'plan_id' => 'required|integer',
                'phone'   => 'required|min:9',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            // -------------------
            // Resolve vendor (need isk_vendors.id and store_id)
            // -------------------

            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            // -------------------
            // Validate plan
            // -------------------

            $plan = $this->plan->findById((int) $body['plan_id']);

            if (!$plan) {
                return Response::notFound('Plan not found or no longer available.');
            }

            // -------------------
            // Format phone
            // -------------------

            $phone = $this->formatPhone($body['phone']);

            if (!$phone) {
                return Response::badRequest('Invalid phone number. Use format: 07XXXXXXXX or 254XXXXXXXXX');
            }

            // -------------------
            // Create pending subscription
            // -------------------

            $initiated = $this->subscription->initiate(
                vendorId: $vendor['id'],
                storeId:  $vendor['store_id'],
                planId:   $plan['id'],
                amount:   $plan['price'],
                method:   'mpesa'
            );

            // -------------------
            // Initiate M-Pesa STK Push
            // -------------------

            $mpesa = new MpesaService();

            $result = $mpesa->stkPush(
                phone:       $phone,
                amount:      $plan['price'],
                reference:   $initiated['subscription_id'],
                description: 'Isokoni POS ' . $plan['name'] . ' Subscription'
            );

            if (!($result['success'] ?? false)) {
                return Response::badRequest(
                    'M-Pesa payment initiation failed. Please try again.',
                    ['mpesa_error' => $result['error'] ?? 'Unknown error']
                );
            }

            $checkoutRequestId = $result['data']['CheckoutRequestID'] ?? null;

            // -------------------
            // Store M-Pesa reference for webhook
            // -------------------

            if ($checkoutRequestId) {
                $this->subscription->storeMpesaReference($initiated['db_id'], $checkoutRequestId);
            }

            return Response::success(
                'M-Pesa STK push sent. Check your phone to approve the payment. ' .
                'Your POS subscription will be activated automatically.',
                [
                    'checkout_request_id' => $checkoutRequestId,
                    'subscription_id'     => $initiated['subscription_id'],
                    'amount'              => $plan['price'],
                    'plan_name'           => $plan['name'],
                    'billing_period'      => $plan['billing_period'],
                    'duration_days'       => $plan['duration_days'],
                    'phone'               => $phone,
                ]
            );

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // PAYMENT STATUS POLL
    // GET /pos/subscriptions/status  [auth]
    // ==========================================================

    /**
     * Poll subscription payment status after initiating M-Pesa.
     * POS app polls this every 3 seconds until payment confirmed or failed.
     * Once active, POS app should re-fetch /pos/auth/subscription.
     */
    public function status(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            // Fetch the most recent subscription regardless of status
            $stmt = $this->pdo->prepare("
                SELECT s.id, s.subscription_id, s.status, s.payment_status,
                       s.started_at, s.expires_at, s.amount,
                       s.mpesa_checkout_request_id,
                       p.name AS plan_name
                FROM isk_pos_subscriptions s
                JOIN isk_pos_plans p ON p.id = s.plan_id
                WHERE s.vendor_id = ?
                ORDER BY s.created_at DESC
                LIMIT 1
            ");
            $stmt->execute([$vendor['id']]);
            $sub = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$sub) {
                return Response::notFound('No subscription found.');
            }

            // Actively resolve against Safaricom when still pending,
            // mirroring the website's Seller\StoreSubscriptionController::
            // pollStatus() and the same pattern used for vendor store
            // subscriptions / auction orders / contract orders — the app
            // was otherwise relying purely on the async webhook, which is
            // why polling could sit on "pending" far longer than the
            // website (which self-heals every 5s poll even if the
            // webhook is slow or never arrives).
            if ($sub['payment_status'] === 'pending' && !empty($sub['mpesa_checkout_request_id'])) {
                $mpesa  = new MpesaService();
                $result = $mpesa->queryStatus($sub['mpesa_checkout_request_id']);
                $data   = $result['data'] ?? [];
                $code   = isset($data['ResultCode']) ? (int) $data['ResultCode'] : null;

                if ($code === 0) {
                    $this->pdo->prepare("
                        UPDATE isk_pos_subscriptions
                        SET payment_status = 'paid', status = 'active', is_current = 1, updated_at = NOW()
                        WHERE id = ?
                    ")->execute([$sub['id']]);
                    $sub['payment_status'] = 'paid';
                    $sub['status'] = 'active';
                } elseif (in_array($code, [1032, 2001, 1019, 1037], true)) {
                    $this->pdo->prepare("
                        UPDATE isk_pos_subscriptions
                        SET payment_status = 'failed', status = 'cancelled', updated_at = NOW()
                        WHERE id = ?
                    ")->execute([$sub['id']]);
                    $sub['payment_status'] = 'failed';
                    $sub['status'] = 'cancelled';
                }
                // Otherwise still pending — leave statuses as-is.
            }

            return Response::success('Status retrieved.', [
                'subscription_id' => $sub['subscription_id'],
                'plan_name'       => $sub['plan_name'],
                'status'          => $sub['status'],
                'payment_status'  => $sub['payment_status'],
                'amount'          => (float) $sub['amount'],
                'started_at'      => $sub['started_at'],
                'expires_at'      => $sub['expires_at'],
                'is_active'       => ($sub['status'] === 'active' && $sub['payment_status'] === 'paid'),
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to check subscription status.');
        }
    }

    // ==========================================================
    // PHONE FORMAT HELPER
    // ==========================================================

    private function formatPhone(string $phone): ?string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($phone, '254') && strlen($phone) === 12) return $phone;
        if (str_starts_with($phone, '0')   && strlen($phone) === 10) return '254' . substr($phone, 1);
        if (str_starts_with($phone, '7')   && strlen($phone) === 9)  return '254' . $phone;
        return null;
    }
}
