<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Pos;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Models\User;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\PosSubscription;

/**
 * --------------------------------------------------------------------------
 * PosAuthController
 * --------------------------------------------------------------------------
 *
 * Sprint S1-4: login() now auto-grants a free trial on first POS login
 * if the vendor has never had any POS subscription. This is a one-time
 * grant — vendors whose paid plan expired do NOT get a second trial.
 *
 * Routes (public — no middleware needed):
 *   POST /api/pos/auth/login          → login()        Contract 1
 *   GET  /api/pos/auth/subscription   → subscription() Contract 2
 */
class PosAuthController
{
    private PDO $pdo;
    private User $user;
    private Vendor $vendor;
    private PosSubscription $subscription;

    public function __construct(PDO $pdo)
    {
        $this->pdo          = $pdo;
        $this->user         = new User($pdo);
        $this->vendor       = new Vendor($pdo);
        $this->subscription = new PosSubscription($pdo);
    }

    // ==========================================================
    // CONTRACT 1 — VENDOR LOGIN
    // POST /pos/auth/login
    // ==========================================================

    public function login(array $request): string
    {
        try {

            $body = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'email'    => 'required|email',
                'password' => 'required|min:6',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $user = $this->user->findByEmail(trim($body['email']));

            if (!$user) {
                return Response::unauthorized('Invalid credentials.');
            }

            if (!password_verify($body['password'], $user['password'])) {
                return Response::unauthorized('Invalid credentials.');
            }

            if ($user['status'] === 'suspended') {
                return Response::forbidden('Your account has been suspended. Please contact support.');
            }

            if ((int) $user['role_id'] !== Auth::ROLE_VENDOR) {
                return Response::forbidden('POS access is only available for vendor accounts.');
            }

            $vendor = $this->vendor->findByUserId((int) $user['id']);

            if (!$vendor) {
                return Response::forbidden('Vendor profile not found. Please complete your vendor registration on the website.');
            }

            if ($vendor['status'] !== 'approved') {
                return Response::forbidden(
                    'Your vendor account is ' . $vendor['status'] . '. ' .
                    'POS access requires an approved vendor account.'
                );
            }

            // -------------------
            // Sprint S1-4: Auto-grant free trial on first POS login.
            // Only fires when the vendor has NEVER had any subscription row.
            // Vendors with expired paid plans do NOT receive a trial.
            // grantTrial() is a no-op if no plans are configured yet.
            // -------------------

            if (!$this->subscription->hasHadSubscription((int) $vendor['id'])) {
                $this->subscription->grantTrial((int) $vendor['id']);
            }

            // -------------------
            // POS SUBSCRIPTION GATE
            //
            // A vendor may only obtain a POS token when their POS subscription
            // is currently usable. First-time vendors are covered by the trial
            // granted just above; vendors whose trial or paid plan has lapsed are
            // blocked here with no token issued, so an unsubscribed account can
            // never reach the POS.
            //
            // We reuse PosSubscription::getCurrent(), which is the single source
            // of truth already used by the /auth/subscription endpoint. It
            // encodes every rule correctly: it only considers the current row
            // (status IN ('active','trial') AND is_current = 1), honours the
            // paid-plan grace period, and returns pos_enabled = false once the
            // plan (plus any grace) has expired. Gating on the same value means
            // login and /auth/subscription can never disagree.
            // -------------------

            $current = $this->subscription->getCurrent((int) $vendor['id']);

            if (!$current || ($current['pos_enabled'] ?? false) !== true) {
                return Response::forbidden(
                    'Your POS subscription is inactive or has expired. ' .
                    'Subscribe to a POS plan to activate your Point of Sale system. ' .
                    'Contact Isokoni for assistance: support@isokoni.com | 0758 821 800'
                );
            }

            // -------------------
            // Generate JWT (identical to main app token)
            // -------------------

            $token     = Auth::generateToken($user);
            $expiresAt = date('Y-m-d\TH:i:s\Z', time() + (int) ($_ENV['JWT_LIFETIME'] ?? 86400 * 30));

            return Response::success('Login successful.', [
                'token'      => $token,
                'expires_at' => $expiresAt,
                'vendor'     => [
                    'id'         => (int) $user['id'],
                    'name'       => trim($user['first_name'] . ' ' . ($user['last_name'] ?? '')),
                    'store_name' => $vendor['business_name'],
                    'store_id'   => $vendor['store_id'],
                    'logo'       => $vendor['logo_url'],
                ],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Login failed. Please try again.');
        }
    }

    // ==========================================================
    // CONTRACT 2 — SUBSCRIPTION CHECK
    // GET /pos/auth/subscription  [bearer token]
    // ==========================================================

    public function subscription(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $subscription = $this->subscription->getCurrent($vendor['id']);

            // The POS uses this trusted server clock to compute days remaining
            // and the grace window, so it never has to rely on the device clock
            // (which a user could roll back to dodge expiry).
            $serverTime = gmdate('Y-m-d\TH:i:s\Z');

            // The store passcode hash lives as a per-vendor key in the existing
            // key-value settings table. It is set/changed only on the website;
            // the POS reads it here, caches it, and verifies the lock passcode
            // against it offline.
            $passcodeStmt = $this->pdo->prepare(
                "SELECT value FROM isk_pos_settings
                 WHERE vendor_id = ? AND `key` = 'pos_passcode_hash' LIMIT 1"
            );
            $passcodeStmt->execute([$vendor['id']]);
            $posPasscodeHash = $passcodeStmt->fetchColumn() ?: null;

            if (!$subscription) {
                // This only fires when grantTrial() silently failed (no plans configured).
                // In normal operation, login() will have created a trial already.
                return Response::success('No active POS subscription found.', [
                    'pos_enabled' => false,
                    'is_trial'    => false,
                    'plans_url'   => '/api/pos/plans',
                    'server_time' => $serverTime,
                    'pos_passcode_hash' => $posPasscodeHash,
                    'message'     => 'Subscribe to a POS plan to activate your Point of Sale system.',
                ]);
            }

            $subscription['server_time'] = $serverTime;
            $subscription['pos_passcode_hash'] = $posPasscodeHash;

            // Product-limit info so the POS can show remaining slots. The
            // server remains the enforcement authority on product create.
            if (array_key_exists('max_products', $subscription)) {
                $countStmt = $this->pdo->prepare(
                    "SELECT COUNT(*) FROM isk_products WHERE vendor_id = ? AND is_active = 1"
                );
                $countStmt->execute([$vendor['id']]);
                $subscription['products_used'] = (int) $countStmt->fetchColumn();
            }

            return Response::success('Subscription fetched.', $subscription);

        } catch (Exception $e) {
            return Response::serverError('Failed to check subscription.');
        }
    }
}
