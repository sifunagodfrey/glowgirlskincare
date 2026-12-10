<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\VendorBalance;
use Isokoni\Api\Models\VendorRevenue;
use Isokoni\Api\Models\VendorOrder;
use Isokoni\Api\Models\VendorProduct;
use Isokoni\Api\Models\VendorWithdrawal;
use Isokoni\Api\Models\VendorQuotation;

/**
 * --------------------------------------------------------------------------
 * VendorDashboardController
 * --------------------------------------------------------------------------
 *
 * Main vendor dashboard summary screen.
 *
 * Routes (vendor middleware required):
 *   GET /api/v2/vendor/dashboard  → index()
 *
 * Returns a single JSON payload with:
 *   vendor         → profile, plan, subscription
 *   balance        → current available earnings
 *   earnings       → lifetime, this month, confirmed
 *   orders         → counts by status + income stats
 *   quotations     → assigned RFQ counts (only if plan allows)
 *   subscription   → current active plan subscription
 *   recent_orders  → last 5 orders
 *   top_products   → top 5 by revenue
 *
 * ID Mapping:
 *   Auth::id()       = isk_users.id (from JWT)
 *   vendor->id       = isk_vendors.id
 *   VendorOrder      uses isk_users.id (via isk_order_items.vendor_id)
 *   VendorBalance    uses isk_vendors.id
 *   VendorRevenue    uses isk_vendors.id
 *   VendorWithdrawal uses isk_vendors.id
 *   VendorQuotation  uses isk_users.id (via isk_quotation_responses.vendor_id)
 *
 */
class VendorDashboardController
{
    private PDO $pdo;
    private Vendor $vendor;
    private VendorBalance $balance;
    private VendorRevenue $revenue;
    private VendorOrder $order;
    private VendorProduct $product;
    private VendorWithdrawal $withdrawal;
    private VendorQuotation $quotation;

    public function __construct(PDO $pdo)
    {
        $this->pdo        = $pdo;
        $this->vendor     = new Vendor($pdo);
        $this->balance    = new VendorBalance($pdo);
        $this->revenue    = new VendorRevenue($pdo);
        $this->order      = new VendorOrder($pdo);
        $this->product    = new VendorProduct($pdo);
        $this->withdrawal = new VendorWithdrawal($pdo);
        $this->quotation  = new VendorQuotation($pdo);
    }

    // ==========================================================
    // DASHBOARD
    // GET /vendor/dashboard  [vendor]
    // ==========================================================

    public function index(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);

            // -------------------
            // Resolve vendor profile (get isk_vendors.id)
            // -------------------

            $vendor = $this->vendor->findByUserId($userId);

            if (!$vendor) {
                return Response::notFound('Vendor profile not found. Please complete your vendor registration.');
            }

            $vendorId = $vendor['id']; // isk_vendors.id

            // -------------------
            // Balance + Revenue (live-computed — withdrawals keyed on
            // isk_vendors.id, order-item earnings keyed on isk_users.id)
            // -------------------

            try { $balance = $this->balance->getByVendorId($vendorId, $userId); } catch (\Throwable $e) { $balance = []; }
            try { $revenueSummary = $this->revenue->getSummary($userId); } catch (\Throwable $e) { $revenueSummary = []; }

            // -------------------
            // Orders (use isk_users.id via isk_order_items.vendor_id)
            // -------------------

            try { $orderStats = $this->order->getStats($userId); } catch (\Throwable $e) { $orderStats = []; }
            try { $orderStats['total_products'] = $this->product->countAll($vendorId); } catch (\Throwable $e) {}
            try { $recentOrders = $this->order->getRecent($userId, 5); } catch (\Throwable $e) { $recentOrders = []; }

            // -------------------
            // Pending withdrawals (use isk_vendors.id)
            // -------------------

            try { $pendingWithdrawals = $this->withdrawal->countPending($vendorId); } catch (\Throwable $e) { $pendingWithdrawals = 0; }

            // -------------------
            // Active subscription (use isk_vendors.id)
            // -------------------

            try { $subscription = $this->vendor->getActiveSubscription($vendorId); } catch (\Throwable $e) { $subscription = null; }

            // -------------------
            // POS subscription (use isk_vendors.id)
            // -------------------

            $posRow = false; $posEnabled = false;
            try {
                $posStmt = $this->pdo->prepare("
                    SELECT s.status, s.expires_at, p.name AS plan_name
                    FROM isk_pos_subscriptions s
                    JOIN isk_pos_plans p ON p.id = s.plan_id
                    WHERE s.vendor_id = ? AND s.is_current = 1
                    LIMIT 1
                ");
                $posStmt->execute([$vendorId]);
                $posRow = $posStmt->fetch(\PDO::FETCH_ASSOC);
                $posEnabled = $posRow &&
                              $posRow['status'] === 'active' &&
                              strtotime($posRow['expires_at']) > time();
            } catch (\Throwable $e) { $posRow = false; $posEnabled = false; }

            // -------------------
            // Quotation stats (only if plan allows access)
            // -------------------

            $quotationStats = null;

            try {
                if ((bool) ($vendor['access_to_quotations'] ?? false) ||
                    $this->quotation->hasQuotationAccess($userId)) {
                    // getStats() compares against isk_quotation_responses.vendor_id,
                    // which stores isk_vendors.id (see VendorQuotationController::
                    // resolveVendorId()) — not the raw JWT user id.
                    $quotationStats = $this->quotation->getStats($vendorId);
                }
            } catch (\Throwable $e) { $quotationStats = null; }

            // -------------------
            // Top 5 products by revenue
            // -------------------

            $topProducts = [];
            try { $topProductsStmt = $this->pdo->prepare("
                SELECT
                    p.id, p.name, p.slug, p.thumbnail,
                    COUNT(DISTINCT oi.order_id)    AS total_orders,
                    COALESCE(SUM(oi.total), 0)     AS total_revenue,
                    COALESCE(SUM(oi.vendor_income),0) AS vendor_income
                FROM isk_products p
                JOIN isk_order_items oi ON oi.product_id = p.id AND oi.vendor_id = ?
                JOIN isk_orders o ON o.id = oi.order_id AND o.payment_status = 'paid'
                WHERE p.vendor_id = ?
                GROUP BY p.id
                ORDER BY vendor_income DESC
                LIMIT 5
            ");
            $topProductsStmt->execute([$userId, $vendorId]);
            $topProducts = $topProductsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $e) { $topProducts = []; }

            return Response::success('Vendor dashboard loaded.', [

                // -------------------
                // Vendor identity + plan
                // -------------------

                'vendor' => [
                    'id'                      => $vendor['id'],
                    'business_name'           => $vendor['business_name'],
                    'slug'                    => $vendor['slug'],
                    'location'                => $vendor['location'],
                    'logo_url'                => $vendor['logo_url'],
                    'status'                  => $vendor['status'],
                    'plan_name'               => $vendor['plan_name'],
                    'product_limit'           => $vendor['product_limit'],
                    'access_to_quotations'    => (bool) ($vendor['access_to_quotations'] ?? false),
                    'allow_bulk_pricing'      => (bool) ($vendor['allow_bulk_pricing'] ?? false),
                    'subscription_expires_at' => $vendor['subscription_expires_at'],
                    // POS access flag — drives POS menu visibility in the app
                    'pos_enabled'             => $posEnabled,
                    'pos_plan'                => $posEnabled ? $posRow['plan_name'] : null,
                ],

                // -------------------
                // Financials
                // -------------------

                'balance' => [
                    'available'   => $balance['available'] ?? 0,
                    'last_payout' => $balance['last_payout'] ?? null,
                ],

                'earnings' => $revenueSummary,

                // -------------------
                // Orders
                // -------------------

                'orders' => $orderStats,

                // -------------------
                // Quotations (null if plan doesn't allow)
                // -------------------

                'quotations' => $quotationStats,

                // -------------------
                // Subscription
                // -------------------

                'subscription' => $subscription ? [
                    'plan_name'      => $subscription['plan_name'],
                    'status'         => $subscription['status'],
                    'payment_status' => $subscription['payment_status'],
                    'end_date'       => $subscription['end_date'],
                    'is_current'     => (bool) $subscription['is_current'],
                ] : null,

                // -------------------
                // Quick counts
                // -------------------

                'pending_withdrawals' => $pendingWithdrawals,

                // -------------------
                // Lists
                // -------------------

                'recent_orders' => $recentOrders,

                'top_products' => array_map(function (array $p): array {
                    return [
                        'id'            => (int) $p['id'],
                        'name'          => $p['name'],
                        'slug'          => $p['slug'],
                        // image_url() builds the full URL using ASSET_URL from .env
                        // and handles null safely — no hardcoded /uploads/ prefix needed
                        'thumbnail'     => image_url($p['thumbnail'] ?? null),
                        'total_orders'  => (int) $p['total_orders'],
                        'total_revenue' => (float) $p['total_revenue'],
                        'vendor_income' => (float) $p['vendor_income'],
                    ];
                }, $topProducts),
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to load vendor dashboard.');
        }
    }
}
