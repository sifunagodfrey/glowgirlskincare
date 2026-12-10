<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\VendorBalance;
use Isokoni\Api\Models\VendorRevenue;
use Isokoni\Api\Models\VendorWithdrawal;
use Core\Services\MailConfigService;
use Core\Services\NotificationEmailService;

/**
 * --------------------------------------------------------------------------
 * VendorEarningsController
 * --------------------------------------------------------------------------
 *
 * Manages vendor earnings, balance, and withdrawal requests.
 * All routes require vendor middleware.
 *
 * Routes:
 *   GET  /api/v2/vendor/earnings           → index()             revenue history
 *   GET  /api/v2/vendor/earnings/balance   → balance()           current balance
 *   GET  /api/v2/vendor/withdrawals        → withdrawals()       withdrawal history
 *   POST /api/v2/vendor/withdrawals        → requestWithdrawal() new request
 *
 * ID Mapping:
 *   - VendorWithdrawal uses isk_vendors.id
 *   - VendorRevenue/VendorBalance earnings are computed LIVE from paid
 *     isk_order_items, keyed on isk_users.id (isk_order_items.vendor_id
 *     is the user id, not isk_vendors.id — a different convention from
 *     isk_products.vendor_id)
 *   - Must call Vendor::findByUserId() first to get both ids
 *
 * Withdrawal Validation (in VendorWithdrawal model):
 *   - Minimum amount: KES 100
 *   - Live-computed balance must cover amount
 *   - (No "single pending withdrawal" restriction — matches the website,
 *     which doesn't have one either)
 *
 * Related Models:  Vendor.php, VendorBalance.php, VendorRevenue.php, VendorWithdrawal.php
 * Related Tables:  isk_vendors, isk_orders, isk_order_items, isk_products,
 *                  isk_product_categories, isk_vat, isk_vendor_withdrawals,
 *                  isk_vendor_payment_methods
 *
 */
class VendorEarningsController
{
    private PDO $pdo;
    private Vendor $vendor;
    private VendorBalance $balance;
    private VendorRevenue $revenue;
    private VendorWithdrawal $withdrawal;

    public function __construct(PDO $pdo)
    {
        $this->pdo        = $pdo;
        $this->vendor     = new Vendor($pdo);
        $this->balance    = new VendorBalance($pdo);
        $this->revenue    = new VendorRevenue($pdo);
        $this->withdrawal = new VendorWithdrawal($pdo);
    }

    // ==========================================================
    // REVENUE HISTORY
    // GET /vendor/earnings  [vendor]
    // ==========================================================

    public function index(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $validation = Validator::validate($query, [
                'source_type' => 'nullable|in:order,refund,commission,adjustment',
                'month'       => 'nullable|integer',
                'year'        => 'nullable|integer',
                'page'        => 'nullable|integer',
                'per_page'    => 'nullable|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Invalid query parameters.', array_keys($validation['errors']));
            }

            $result = $this->revenue->getHistory($vendor['id'], [
                'source_type' => $query['source_type'] ?? null,
                'month'       => $query['month']       ?? null,
                'year'        => $query['year']        ?? null,
                'page'        => $query['page']        ?? 1,
                'per_page'    => $query['per_page']    ?? 15,
            ]);

            // -------------------
            // Append summary to response
            // -------------------

            $summary = $this->revenue->getSummary($userId);

            return Response::success('Earnings fetched successfully.', [
                'summary'    => $summary,
                'history'    => $result['data'],
                'pagination' => $result['pagination'],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch earnings.');
        }
    }

    // ==========================================================
    // BALANCE
    // GET /vendor/earnings/balance  [vendor]
    // ==========================================================

    public function balance(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $balance        = $this->balance->getByVendorId($vendor['id'], $userId);
            $revenueSummary = $this->revenue->getSummary($userId);
            $paymentMethods = $this->vendor->getPaymentMethods($vendor['id']);

            return Response::success('Balance fetched successfully.', [
                'balance'         => $balance,
                'revenue_summary' => $revenueSummary,
                'payout_methods'  => $paymentMethods,
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch balance.');
        }
    }

    // ==========================================================
    // WITHDRAWAL HISTORY
    // GET /vendor/withdrawals  [vendor]
    // ==========================================================

    public function withdrawals(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $validation = Validator::validate($query, [
                'status'   => 'nullable|in:pending,approved,rejected,paid',
                'page'     => 'nullable|integer',
                'per_page' => 'nullable|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Invalid query parameters.', array_keys($validation['errors']));
            }

            $result = $this->withdrawal->getByVendorId($vendor['id'], [
                'status'   => $query['status']   ?? null,
                'page'     => $query['page']     ?? 1,
                'per_page' => $query['per_page'] ?? 10,
            ]);

            return Response::paginated($result, 'Withdrawals fetched successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch withdrawals.');
        }
    }

    // ==========================================================
    // REQUEST WITHDRAWAL
    // POST /vendor/withdrawals  [vendor]
    // ==========================================================

    public function requestWithdrawal(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            // -------------------
            // Validate input
            // -------------------

            $validation = Validator::validate($body, [
                'amount' => 'required|numeric',
                'method' => 'required|in:Mpesa,Bank Transfer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $amount = (float) $body['amount'];
            $method = $body['method'];

            // -------------------
            // Check vendor has a registered payout method for this type
            // -------------------

            $methods = $this->vendor->getPaymentMethods($vendor['id']);
            $hasMethod = array_filter($methods, fn($m) => $m['method'] === $method);

            if (empty($hasMethod)) {
                return Response::badRequest(
                    "You don't have a {$method} payout account registered. " .
                    "Please add it in your store settings first."
                );
            }

            // -------------------
            // Request withdrawal (validates live-computed balance)
            // -------------------

            $withdrawalId = $this->withdrawal->request($vendor['id'], $userId, $amount, $method);

            // ── Email: withdrawal request confirmation ────────────
            try {
                MailConfigService::load($this->pdo);
                $body_html = "
                    <p>Hi <strong>" . htmlspecialchars($vendor['first_name'] ?? 'Vendor', ENT_QUOTES) . "</strong>,</p>
                    <p>Your withdrawal request has been received.</p>
                    <p><strong>Amount:</strong> KES " . number_format($amount, 2) . "<br>
                       <strong>Method:</strong> {$method}<br>
                       <strong>Status:</strong> Pending review</p>
                    <p>Withdrawals are processed within 2-3 business days.</p>";
                (new NotificationEmailService())->send_raw(
                    $vendor['email'] ?? '',
                    'Withdrawal Request Received',
                    $body_html
                );
            } catch (\Throwable $e) {}
            // ────────────────────────────────────────────────────────

            return Response::success(
                'Withdrawal request submitted. It will be reviewed and processed within 2-3 business days.',
                [
                    'withdrawal_id' => $withdrawalId,
                    'amount'        => $amount,
                    'method'        => $method,
                    'status'        => 'pending',
                ],
                null, 201
            );

        } catch (Exception $e) {
            // VendorWithdrawal::request() throws descriptive messages
            return Response::badRequest($e->getMessage());
        }
    }
}
