<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Core\Services\MpesaService;
use Isokoni\Api\Core\Services\MailConfigService;
use Core\Services\NotificationEmailService;

/**
 * ─────────────────────────────────────────────────────────────
 * VendorSubscriptionController
 * ─────────────────────────────────────────────────────────────
 *
 * GET  /v2/vendor/subscriptions           → current subscription
 * GET  /v2/vendor/subscriptions/plans     → available plans
 * POST /v2/vendor/subscriptions/pay/mpesa → initiate STK push
 * POST /v2/vendor/subscriptions/pay/status→ poll payment status (actively
 *                                            re-queries M-Pesa each call,
 *                                            mirrors the website's own
 *                                            client-driven polling — there
 *                                            is no webhook branch for
 *                                            vendor store subscriptions,
 *                                            same as the website)
 * POST /v2/vendor/subscriptions/cancel    → cancel, instant revert to Free
 */
class VendorSubscriptionController
{
    private PDO    $pdo;
    private Vendor $vendor;

    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->vendor = new Vendor($pdo);
    }

    // ==========================================================
    // GET CURRENT SUBSCRIPTION
    // GET /v2/vendor/subscriptions
    // ==========================================================

    public function current(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $vendorId = $vendor['id'];

            try {
                $stmt = $this->pdo->prepare("
                    SELECT
                        s.id, s.plan_id, s.status, s.payment_status,
                        s.start_date, s.end_date, s.is_current,
                        p.name  AS plan_name,
                        p.price AS plan_price,
                        p.product_limit,
                        p.allow_bulk_pricing,
                        p.access_to_quotations,
                        p.featured_listing,
                        p.support_level
                    FROM isk_subscriptions s
                    JOIN isk_vendor_plans p ON p.id = s.plan_id
                    WHERE s.vendor_id = ? AND s.is_current = 1 AND s.status = 'active'
                    ORDER BY s.created_at DESC
                    LIMIT 1
                ");
                $stmt->execute([$vendorId]);
                $sub = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            } catch (Exception $e) {
                $sub = null;
            }

            return Response::success('Subscription fetched.', $sub);

        } catch (Exception $e) {
            return Response::serverError('Failed to load subscription.');
        }
    }

    // ==========================================================
    // GET AVAILABLE PLANS
    // GET /v2/vendor/subscriptions/plans
    // ==========================================================

    public function plans(array $request): string
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT
                    id, name, description, price,
                    product_limit, allow_bulk_pricing,
                    access_to_quotations, featured_listing,
                    support_level, is_active
                FROM isk_vendor_plans
                WHERE is_active = 1
                ORDER BY price ASC
            ");
            $stmt->execute();
            $plans = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // Cast types
            $plans = array_map(function ($p) {
                return [
                    'id'                    => (int)    $p['id'],
                    'name'                  => (string) $p['name'],
                    'description'           => (string) ($p['description'] ?? ''),
                    'price'                 => (float)  $p['price'],
                    'product_limit'         => (int)    $p['product_limit'],
                    'allow_bulk_pricing'    => (bool)   $p['allow_bulk_pricing'],
                    'access_to_quotations'  => (bool)   $p['access_to_quotations'],
                    'featured_listing'      => (bool)   ($p['featured_listing'] ?? false),
                    'support_level'         => (string) ($p['support_level'] ?? 'basic'),
                ];
            }, $plans);

            return Response::success('Plans fetched.', $plans);

        } catch (Exception $e) {
            return Response::serverError('Failed to load plans.');
        }
    }

    // ==========================================================
    // INITIATE M-PESA STK PUSH FOR PLAN PAYMENT
    // POST /v2/vendor/subscriptions/pay/mpesa
    // Body: { plan_id: int, phone: string }
    // ==========================================================

    public function payMpesa(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];
            if (empty($body)) {
                $body = json_decode(file_get_contents('php://input'), true) ?? [];
            }

            $planId = (int)    ($body['plan_id'] ?? 0);
            $phone  = (string) ($body['phone']   ?? '');

            if ($planId <= 0) {
                return Response::badRequest('plan_id is required.');
            }
            if (empty(trim($phone))) {
                return Response::badRequest('Phone number is required.');
            }

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }
            $vendorId = $vendor['id'];

            // Load plan
            $planStmt = $this->pdo->prepare(
                "SELECT id, name, price FROM isk_vendor_plans WHERE id = ? AND is_active = 1 LIMIT 1"
            );
            $planStmt->execute([$planId]);
            $plan = $planStmt->fetch(PDO::FETCH_ASSOC);

            if (!$plan) {
                return Response::notFound('Plan not found or inactive.');
            }

            $amount = (float) $plan['price'];
            if ($amount <= 0) {
                // Free plan — activate immediately without payment
                return $this->activatePlan($vendorId, $planId, 'free');
            }

            // Format phone
            $phone = preg_replace('/\D/', '', $phone);
            if (str_starts_with($phone, '0')) {
                $phone = '254' . substr($phone, 1);
            }

            // Cancel any other still-pending payment attempts for this
            // vendor first (mirrors the website's initiatePayment()) —
            // avoids orphaned pending rows piling up on retry. The
            // vendor's actual CURRENT plan is deliberately left alone
            // here — it only changes once payment is confirmed
            // (payStatus()), so a payment merely being in progress never
            // makes the vendor appear planless.
            $this->pdo->prepare("
                UPDATE isk_subscriptions
                SET status = 'cancelled', payment_status = 'Failed'
                WHERE vendor_id = ? AND payment_status = 'Pending'
            ")->execute([$vendorId]);

            $startDate = date('Y-m-d');
            $endDate   = date('Y-m-d', strtotime('+1 month'));

            $this->pdo->prepare("
                INSERT INTO isk_subscriptions
                    (vendor_id, plan_id, amount, status, payment_status, is_current, start_date, end_date, created_at)
                VALUES (?, ?, ?, 'cancelled', 'Pending', 0, ?, ?, NOW())
            ")->execute([$vendorId, $planId, $amount, $startDate, $endDate]);

            $subId = (int) $this->pdo->lastInsertId();

            // STK push via MpesaService
            $accountRef = 'SUB-' . $subId;
            $mpesa      = new MpesaService();
            $mpesaRes   = $mpesa->stkPush(
                phone:       $phone,
                amount:      $amount,
                reference:   $accountRef,
                description: 'Isokoni ' . $plan['name'] . ' Plan'
            );

            if (!($mpesaRes['success'] ?? false)) {
                return Response::badRequest(
                    $mpesaRes['error'] ?? 'M-Pesa STK push failed. Please try again.'
                );
            }

            // Store checkout request ID for polling
            $checkoutId = $mpesaRes['data']['CheckoutRequestID'] ?? null;
            if ($checkoutId) {
                $this->pdo->prepare("
                    UPDATE isk_subscriptions
                    SET checkout_request_id = ?
                    WHERE id = ?
                ")->execute([$checkoutId, $subId]);
            }

            return Response::success('M-Pesa prompt sent. Check your phone.', [
                'subscription_id' => $subId,
                'checkout_id'     => $checkoutId,
            ]);

        } catch (Exception $e) {
            return Response::serverError('Subscription payment failed: ' . $e->getMessage());
        }
    }

    // ==========================================================
    // POLL PAYMENT STATUS
    // POST /v2/vendor/subscriptions/pay/status
    // Body: { sub_id: int }
    // ==========================================================

    public function payStatus(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];
            if (empty($body)) {
                $body = json_decode(file_get_contents('php://input'), true) ?? [];
            }

            $subId = (int) ($body['sub_id'] ?? 0);
            if ($subId <= 0) {
                return Response::badRequest('sub_id is required.');
            }

            $stmt = $this->pdo->prepare("
                SELECT s.id, s.vendor_id, s.plan_id, s.payment_status, s.status,
                       s.checkout_request_id, p.name AS plan_name, p.product_limit
                FROM isk_subscriptions s
                JOIN isk_vendors v ON v.id = s.vendor_id
                JOIN isk_vendor_plans p ON p.id = s.plan_id
                WHERE s.id = ? AND v.user_id = ?
                LIMIT 1
            ");
            $stmt->execute([$subId, $userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return Response::notFound('Subscription not found.');
            }

            // Already resolved — no need to re-query M-Pesa.
            if ($row['payment_status'] === 'Paid') {
                return Response::success('Status fetched.', ['status' => 'paid']);
            }
            if ($row['payment_status'] === 'Failed') {
                return Response::success('Status fetched.', ['status' => 'failed']);
            }

            if (empty($row['checkout_request_id'])) {
                return Response::success('Status fetched.', ['status' => 'pending']);
            }

            // Actively resolve, mirroring the website's pollStatus() —
            // this endpoint is the only thing that ever transitions a
            // pending subscription payment; there is no webhook branch
            // for vendor store subscriptions (same as the website).
            $mpesa  = new MpesaService();
            $result = $mpesa->queryStatus($row['checkout_request_id']);
            $data   = $result['data'] ?? [];
            $code   = isset($data['ResultCode']) ? (int) $data['ResultCode'] : null;

            if ($code === 0) {
                $vendorId = (int) $row['vendor_id'];
                $planId   = (int) $row['plan_id'];

                $this->pdo->prepare("
                    UPDATE isk_subscriptions
                    SET status = 'cancelled', is_current = 0
                    WHERE vendor_id = ? AND is_current = 1
                ")->execute([$vendorId]);

                $this->pdo->prepare("
                    UPDATE isk_subscriptions
                    SET status = 'active', payment_status = 'Paid', is_current = 1
                    WHERE id = ?
                ")->execute([$subId]);

                $this->pdo->prepare("
                    UPDATE isk_vendors SET plan_id = ?, subscription_started = NOW() WHERE id = ?
                ")->execute([$planId, $vendorId]);

                try {
                    $vendor = $this->vendor->findById($vendorId) ?? [];
                    MailConfigService::load($this->pdo);
                    (new NotificationEmailService())->subscriptionActivated(
                        $vendor,
                        ['name' => $row['plan_name'], 'product_limit' => $row['product_limit']],
                        date('Y-m-d')
                    );
                } catch (\Throwable $e) {}

                return Response::success('Status fetched.', ['status' => 'paid']);
            }

            // Known Safaricom failure/cancellation codes, matching the
            // website's exact list.
            if (in_array($code, [1032, 2001, 1019, 1037], true)) {
                $this->pdo->prepare("
                    UPDATE isk_subscriptions
                    SET status = 'cancelled', payment_status = 'Failed'
                    WHERE id = ?
                ")->execute([$subId]);

                try {
                    $vendor = $this->vendor->findById((int) $row['vendor_id']) ?? [];
                    MailConfigService::load($this->pdo);
                    (new NotificationEmailService())->subscriptionPaymentFailed(
                        $vendor,
                        ['name' => $row['plan_name']]
                    );
                } catch (\Throwable $e) {}

                return Response::success('Status fetched.', ['status' => 'failed']);
            }

            return Response::success('Status fetched.', ['status' => 'pending']);

        } catch (Exception $e) {
            return Response::serverError('Failed to check status.');
        }
    }

    // ==========================================================
    // CANCEL SUBSCRIPTION — instant revert to the Free plan
    // POST /v2/vendor/subscriptions/cancel
    // ==========================================================

    public function cancel(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }
            $vendorId = (int) $vendor['id'];

            // Resolved dynamically rather than hardcoded — the live Free
            // plan's id doesn't match the website's own hardcoded
            // assumption, confirmed against the current isk_vendor_plans
            // data.
            $freePlanStmt = $this->pdo->prepare(
                "SELECT id, name FROM isk_vendor_plans WHERE price = 0 AND is_active = 1 ORDER BY id ASC LIMIT 1"
            );
            $freePlanStmt->execute();
            $freePlan = $freePlanStmt->fetch(PDO::FETCH_ASSOC);

            if (!$freePlan) {
                return Response::serverError('No free plan is currently configured.');
            }
            $freePlanId = (int) $freePlan['id'];

            $this->pdo->prepare("
                UPDATE isk_subscriptions
                SET status = 'cancelled', is_current = 0
                WHERE vendor_id = ? AND is_current = 1
            ")->execute([$vendorId]);

            $startDate = date('Y-m-d');
            $endDate   = date('Y-m-d', strtotime('+100 years'));

            $this->pdo->prepare("
                INSERT INTO isk_subscriptions
                    (vendor_id, plan_id, amount, status, payment_status, is_current, start_date, end_date, created_at)
                VALUES (?, ?, 0, 'active', 'Paid', 1, ?, ?, NOW())
            ")->execute([$vendorId, $freePlanId, $startDate, $endDate]);

            $this->pdo->prepare(
                "UPDATE isk_vendors SET plan_id = ?, subscription_started = NOW() WHERE id = ?"
            )->execute([$freePlanId, $vendorId]);

            try {
                MailConfigService::load($this->pdo);
                (new NotificationEmailService())->subscriptionCancelled($vendor, $freePlan);
            } catch (\Throwable $e) {}

            return Response::success('Subscription cancelled. You have been moved to the Free plan.');

        } catch (Exception $e) {
            return Response::serverError('Failed to cancel subscription.');
        }
    }

    // ==========================================================
    // PRIVATE: ACTIVATE PLAN (free / already paid)
    // ==========================================================

    private function activatePlan(int $vendorId, int $planId, string $method = 'mpesa'): string
    {
        try {
            $this->pdo->prepare("
                UPDATE isk_subscriptions
                SET status = 'cancelled', is_current = 0
                WHERE vendor_id = ? AND is_current = 1
            ")->execute([$vendorId]);

            $planStmt = $this->pdo->prepare("SELECT name, price, product_limit FROM isk_vendor_plans WHERE id = ? LIMIT 1");
            $planStmt->execute([$planId]);
            $plan = $planStmt->fetch(PDO::FETCH_ASSOC) ?: ['name' => '', 'price' => 0, 'product_limit' => 0];

            $startDate = date('Y-m-d');
            // Free plans don't meaningfully expire — mirrors the
            // website's cancel()/switchPlan() convention of +100 years
            // for the Free plan; paid plans get a real 1-month period.
            $endDate = ((float) $plan['price'] <= 0)
                ? date('Y-m-d', strtotime('+100 years'))
                : date('Y-m-d', strtotime('+1 month'));

            $this->pdo->prepare("
                INSERT INTO isk_subscriptions
                    (vendor_id, plan_id, amount, status, payment_status, is_current, start_date, end_date, created_at)
                VALUES (?, ?, ?, 'active', 'Paid', 1, ?, ?, NOW())
            ")->execute([$vendorId, $planId, (float) $plan['price'], $startDate, $endDate]);

            $subId = (int) $this->pdo->lastInsertId();

            // Update vendor's plan_id
            $this->pdo->prepare(
                "UPDATE isk_vendors SET plan_id = ?, subscription_started = NOW() WHERE id = ?"
            )->execute([$planId, $vendorId]);

            try {
                $vendor = $this->vendor->findById($vendorId) ?? [];
                MailConfigService::load($this->pdo);
                (new NotificationEmailService())->subscriptionActivated(
                    $vendor,
                    ['name' => $plan['name'], 'product_limit' => $plan['product_limit']],
                    $endDate
                );
            } catch (\Throwable $e) {}

            return Response::success('Plan activated.', [
                'subscription_id' => $subId,
                'checkout_id'     => null,
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to activate plan.');
        }
    }
}
