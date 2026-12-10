<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * PosSubscription — PDO model for isk_pos_subscriptions.
 *
 * Real live columns (confirmed from phpMyAdmin export June 2026):
 *   id, vendor_id, plan_id, subscription_id, status, amount, currency,
 *   payment_status, payment_method (ENUM mpesa|bank_transfer|manual),
 *   mpesa_checkout_request_id, started_at, expires_at, auto_renew,
 *   is_current, is_trial, trial_started_at, trial_ends_at,
 *   activated_by, notes, created_at, updated_at
 *
 * NOTE: No store_id column. payment_method is ENUM, not VARCHAR.
 */
class PosSubscription
{
    public function __construct(private PDO $pdo) {}

    // =========================================================
    // CONTRACT 2 — GET CURRENT SUBSCRIPTION
    // =========================================================

    public function getCurrent(int $vendorId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                s.id,
                s.subscription_id,
                s.status,
                s.payment_status,
                s.expires_at,
                s.started_at,
                s.is_trial,
                s.trial_started_at,
                s.trial_ends_at,
                p.name           AS plan_name,
                p.slug           AS plan_slug,
                p.price          AS plan_price,
                p.billing_period,
                p.max_terminals,
                p.max_products,
                p.grace_days,
                p.features,
                COALESCE(p.max_devices, 1) AS max_devices
            FROM isk_pos_subscriptions s
            JOIN isk_pos_plans p ON p.id = s.plan_id
            WHERE s.vendor_id   = :vendor_id
              AND s.status      IN ('active', 'trial')
              AND s.is_current  = 1
            ORDER BY s.expires_at DESC
            LIMIT 1
        ");
        $stmt->execute([':vendor_id' => $vendorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) return null;

        $now       = time();
        $isTrial   = (bool) ($row['is_trial'] ?? false);
        $expiresTs = strtotime($row['expires_at']);
        $graceDays = $isTrial ? 0 : (int) ($row['grace_days'] ?? 0);
        $graceEndTs = $expiresTs + ($graceDays * 86400);

        $isExpired     = $now > $graceEndTs;
        $inGrace       = !$isTrial && $now > $expiresTs && $now <= $graceEndTs;
        $posEnabled    = !$isExpired;
        $daysRemaining = $expiresTs > $now
            ? (int) ceil(($expiresTs - $now) / 86400)
            : 0;

        $allFeatures = [];
        if (!empty($row['features'])) {
            $decoded     = json_decode($row['features'], true);
            $allFeatures = is_array($decoded) ? $decoded : [];
        }

        if ($inGrace) {
            $premium     = ['advanced_reports', 'kra_tims', 'multi_terminal', 'cloud_backup'];
            $allFeatures = array_values(array_diff($allFeatures, $premium));
        }

        return [
            'id'   => (int) $row['id'],
            'plan' => [
                'name'           => $row['plan_name'],
                'slug'           => $row['plan_slug'],
                'price'          => (float) $row['plan_price'],
                'billing_period' => $row['billing_period'],
                'max_terminals'  => $row['max_terminals'] ? (int) $row['max_terminals'] : null,
            ],
            'pos_enabled'          => $posEnabled,
            'subscription_id'      => $row['subscription_id'],
            'features'             => $allFeatures,
            'expires_at'           => date('Y-m-d\TH:i:s\Z', $expiresTs),
            'days_remaining'       => $daysRemaining,
            'in_grace_period'      => $inGrace,
            'max_terminals'        => $row['max_terminals'] ? (int) $row['max_terminals'] : null,
            // S1-3: trial fields (additive — existing clients ignore)
            'is_trial'             => $isTrial,
            'trial_started_at'     => $isTrial && $row['trial_started_at']
                ? date('Y-m-d\TH:i:s\Z', strtotime($row['trial_started_at']))
                : null,
            'trial_ends_at'        => $isTrial
                ? date('Y-m-d\TH:i:s\Z', $expiresTs)
                : null,
            'trial_days_remaining' => $isTrial ? $daysRemaining : null,
        ];
    }

    // =========================================================
    // S1-4 — TRIAL AUTO-GRANT
    // =========================================================

    public function hasHadSubscription(int $vendorId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_pos_subscriptions WHERE vendor_id = :vid"
        );
        $stmt->execute([':vid' => $vendorId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function grantTrial(int $vendorId, int $trialDays = 0): bool
    {
        // Find trial plan
        $stmt = $this->pdo->prepare(
            "SELECT id, trial_days FROM isk_pos_plans
             WHERE is_active = 1 AND slug = 'pos-trial' LIMIT 1"
        );
        $stmt->execute();
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$plan) {
            // Fallback: cheapest non-trial active plan
            $stmt = $this->pdo->prepare(
                "SELECT id, trial_days FROM isk_pos_plans
                 WHERE is_active = 1 AND slug != 'pos-trial'
                 ORDER BY price ASC LIMIT 1"
            );
            $stmt->execute();
            $plan = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$plan) return false;

        $planId    = (int) $plan['id'];
        if ($trialDays <= 0) $trialDays = (int) ($plan['trial_days'] ?? 90);
        if ($trialDays <= 0) $trialDays = 90;

        $now      = new \DateTime();
        $trialEnd = (clone $now)->modify("+{$trialDays} days");
        $subId    = 'POS-TRIAL-' . strtoupper(substr(bin2hex(random_bytes(8)), 0, 12));

        // Mark any existing subscription as not current (safety)
        $this->pdo->prepare(
            "UPDATE isk_pos_subscriptions SET is_current = 0 WHERE vendor_id = ?"
        )->execute([$vendorId]);

        // payment_method ENUM only allows: mpesa | bank_transfer | manual
        $stmt = $this->pdo->prepare("
            INSERT INTO isk_pos_subscriptions
                (vendor_id, plan_id, subscription_id, status, amount, currency,
                 payment_status, payment_method,
                 is_current, is_trial,
                 trial_started_at, trial_ends_at,
                 started_at, expires_at,
                 created_at, updated_at)
            VALUES
                (:vendor_id, :plan_id, :sub_id, 'trial', 0.00, 'KES',
                 'free', 'manual',
                 1, 1,
                 :trial_start, :trial_end,
                 :started_at, :expires_at,
                 NOW(), NOW())
        ");

        return $stmt->execute([
            ':vendor_id'   => $vendorId,
            ':plan_id'     => $planId,
            ':sub_id'      => $subId,
            ':trial_start' => $now->format('Y-m-d H:i:s'),
            ':trial_end'   => $trialEnd->format('Y-m-d H:i:s'),
            ':started_at'  => $now->format('Y-m-d H:i:s'),
            ':expires_at'  => $trialEnd->format('Y-m-d H:i:s'),
        ]);
    }

    // =========================================================
    // S2-6 — DEVICE LIMIT
    // =========================================================

    public function getMaxDevices(int $vendorId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COALESCE(p.max_devices, 1) AS max_devices
            FROM isk_pos_subscriptions s
            JOIN isk_pos_plans p ON p.id = s.plan_id
            WHERE s.vendor_id  = :vid
              AND s.status     IN ('active', 'trial')
              AND s.is_current = 1
            LIMIT 1
        ");
        $stmt->execute([':vid' => $vendorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (int) $row['max_devices'] : 1;
    }

    // =========================================================
    // EXISTING: INITIATION (payMpesa flow)
    // =========================================================

    public function initiate(int $vendorId, string $storeId, int $planId,
                              float $amount, string $method): array
    {
        $subId = 'POS-' . strtoupper(substr(md5($vendorId . $planId . microtime()), 0, 6))
               . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

        // Validate method against ENUM
        $allowedMethods = ['mpesa', 'bank_transfer', 'manual'];
        $method = in_array($method, $allowedMethods) ? $method : 'mpesa';

        $this->pdo->prepare(
            "UPDATE isk_pos_subscriptions SET is_current = 0 WHERE vendor_id = ?"
        )->execute([$vendorId]);

        $stmt = $this->pdo->prepare("
            INSERT INTO isk_pos_subscriptions
                (vendor_id, plan_id, subscription_id, status, amount, currency,
                 payment_status, payment_method, is_current, created_at, updated_at)
            VALUES (?, ?, ?, 'pending', ?, 'KES', 'pending', ?, 1, NOW(), NOW())
        ");
        $stmt->execute([$vendorId, $planId, $subId, $amount, $method]);

        return [
            'db_id'           => (int) $this->pdo->lastInsertId(),
            'subscription_id' => $subId,
        ];
    }

    public function storeMpesaReference(int $dbId, string $checkoutRequestId): void
    {
        $this->pdo->prepare(
            "UPDATE isk_pos_subscriptions
             SET mpesa_checkout_request_id = ?, updated_at = NOW()
             WHERE id = ?"
        )->execute([$checkoutRequestId, $dbId]);
    }

    public function getHistory(int $vendorId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT s.id, s.subscription_id, s.status, s.payment_status,
                   s.is_trial, s.started_at, s.expires_at, s.amount, s.created_at,
                   p.name AS plan_name, p.slug AS plan_slug, p.price AS plan_price
            FROM isk_pos_subscriptions s
            JOIN isk_pos_plans p ON p.id = s.plan_id
            WHERE s.vendor_id = :vid
            ORDER BY s.created_at DESC
        ");
        $stmt->execute([':vid' => $vendorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // =========================================================
    // M-PESA CALLBACK SUPPORT
    //
    // These three methods were called by PaymentWebhookController::mpesa()
    // but never existed on this class — every single M-Pesa webhook call
    // (not just POS subscription ones) fatal-errored at
    // findByMpesaReference() with "Call to undefined method", since that
    // call happens unconditionally before the order-payment branch is
    // even reached. A PHP Error isn't caught by the controller's
    // catch (Exception $e), so no M-Pesa payment of any kind could ever
    // be confirmed via the webhook.
    // =========================================================

    public function findByMpesaReference(string $checkoutRequestId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, vendor_id, amount, currency
            FROM isk_pos_subscriptions
            WHERE mpesa_checkout_request_id = ? AND payment_status = 'pending'
            LIMIT 1
        ");
        $stmt->execute([$checkoutRequestId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Mirrors the website's handlePosSubscriptionMpesaCallback() success
     * branch exactly: payment_status/status/is_current on the subscription,
     * plus an isk_pos_subscription_payments audit row.
     */
    public function activate(
        int $id,
        string $transactionId,
        string $checkoutRequestId,
        float $amount,
        string $rawPayload
    ): void {
        $this->pdo->prepare("
            UPDATE isk_pos_subscriptions
            SET payment_status = 'paid', status = 'active', is_current = 1, updated_at = NOW()
            WHERE id = ?
        ")->execute([$id]);

        $stmt = $this->pdo->prepare("
            SELECT vendor_id, currency FROM isk_pos_subscriptions WHERE id = ?
        ");
        $stmt->execute([$id]);
        $sub = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $this->pdo->prepare("
            INSERT INTO isk_pos_subscription_payments
                (subscription_id, vendor_id, amount, currency, method,
                 reference, transaction_id, status, gateway_response, paid_at, created_at)
            VALUES (?, ?, ?, ?, 'mpesa', ?, ?, 'paid', ?, NOW(), NOW())
        ")->execute([
            $id,
            $sub['vendor_id'] ?? null,
            $amount,
            $sub['currency'] ?? 'KES',
            $checkoutRequestId,
            $transactionId,
            $rawPayload,
        ]);
    }

    /**
     * Mirrors the website's failure branch: payment_status/status on the
     * subscription only — no audit row (the website doesn't create one
     * for failed POS subscription payments either).
     */
    public function markFailed(int $id): void
    {
        $this->pdo->prepare("
            UPDATE isk_pos_subscriptions
            SET payment_status = 'failed', status = 'cancelled', updated_at = NOW()
            WHERE id = ?
        ")->execute([$id]);
    }
}
