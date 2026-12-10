<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Pos;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\PosSubscription;

/*
 * PosCustomerController
 *
 * Manages POS walk-in customer records and loyalty point manual adjustments.
 * All records are scoped to the authenticated vendor.
 *
 * Routes (Bearer token required):
 *   GET   /pos/customers          index()        list customers
 *   POST  /pos/customers          store()        register new customer
 *   GET   /pos/customers/{id}     show()         customer detail + history
 *   PATCH /pos/customers/{id}/loyalty  adjustLoyalty()  manual points adjustment
 *
 * Resolves: Entry 8 (cannot link sale to customer, loyalty points)
 */
class PosCustomerController
{
    private PDO             $pdo;
    private Vendor          $vendor;
    private PosSubscription $subscription;

    public function __construct(PDO $pdo)
    {
        $this->pdo          = $pdo;
        $this->vendor       = new Vendor($pdo);
        $this->subscription = new PosSubscription($pdo);
    }

    /* ==========================================================
       LIST CUSTOMERS
       GET /pos/customers  [auth]
       Query: ?q= (phone/name search), ?page=, ?per_page=
       ========================================================== */

    public function index(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $page    = max(1, (int) ($query['page'] ?? 1));
            $perPage = min(100, (int) ($query['per_page'] ?? 20));
            $offset  = ($page - 1) * $perPage;
            $q       = trim($query['q'] ?? '');

            $where  = 'WHERE c.vendor_id = ?';
            $params = [$vendor['id']];

            // Incremental pull. A till syncs every few minutes, and without
            // this it re-downloads the whole customer book each time. The
            // column is resolved at runtime so this works whether or not the
            // table carries updated_at.
            $since = trim($query['since'] ?? '');
            if ($since !== '') {
                $stampCol  = $this->changeColumn('isk_pos_customers');
                $where    .= " AND c.{$stampCol} > ?";
                $params[]  = $since;
            }

            if ($q !== '') {
                $where    .= ' AND (c.phone LIKE ? OR c.first_name LIKE ? OR c.last_name LIKE ?)';
                $like      = "%{$q}%";
                $params[]  = $like;
                $params[]  = $like;
                $params[]  = $like;
            }

            $countStmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM isk_pos_customers c {$where}"
            );
            $countStmt->execute($params);
            $total = (int) $countStmt->fetchColumn();

            $stampSelect = $this->changeColumn('isk_pos_customers');

            $stmt = $this->pdo->prepare("
                SELECT c.id, c.first_name, c.last_name, c.phone, c.email,
                       c.loyalty_points, c.loyalty_tier_id, c.total_spent,
                       c.total_visits, c.last_visit_at, c.is_active,
                       c.created_at, c.{$stampSelect} AS changed_at,
                       t.name AS tier_name, t.badge_color
                FROM isk_pos_customers c
                LEFT JOIN isk_pos_loyalty_tiers t ON t.id = c.loyalty_tier_id
                {$where}
                ORDER BY c.last_visit_at DESC, c.first_name ASC
                LIMIT ? OFFSET ?
            ");
            $params[] = $perPage;
            $params[] = $offset;
            $stmt->execute($params);

            return Response::success('Customers fetched.', [
                'customers'  => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'pagination' => compact('total', 'page', 'perPage'),
                // The server's own clock, for the client to send back as
                // `since` next time. Using the till's clock instead would drop
                // records whenever the two disagree.
                'server_time' => date('Y-m-d H:i:s'),
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch customers.');
        }
    }

    /* ==========================================================
       REGISTER CUSTOMER
       POST /pos/customers  [auth]
       Body: { first_name, phone, last_name?, email? }
       ========================================================== */

    public function store(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            /* Normalise empty strings from older client versions */
            if (empty(trim($body['first_name'] ?? ''))) {
                $body['first_name'] = 'Customer';
            }
            if (isset($body['email']) && trim($body['email']) === '') {
                $body['email'] = null;
            }

            $validation = Validator::validate($body, [
                'first_name' => 'required|max:100',
                'phone'      => 'required|max:30',
            ]);
            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            /* Check for duplicate phone — return existing record (idempotent) */
            $dupStmt = $this->pdo->prepare(
                "SELECT id FROM isk_pos_customers WHERE vendor_id = ? AND phone = ? LIMIT 1"
            );
            $dupStmt->execute([$vendor['id'], trim($body['phone'])]);
            $existingId = $dupStmt->fetchColumn();
            if ($existingId) {
                return Response::success('Customer already exists.', [
                    'customer_id' => (int) $existingId,
                    'duplicate'   => true,
                ]);
            }

            $this->pdo->prepare("
                INSERT INTO isk_pos_customers
                    (vendor_id, first_name, last_name, phone, email, synced_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ")->execute([
                $vendor['id'],
                trim($body['first_name']),
                trim($body['last_name'] ?? ''),
                trim($body['phone']),
                ($body['email'] ?? null) ?: null,
            ]);
            $customerId = (int) $this->pdo->lastInsertId();

            $custStmt = $this->pdo->prepare(
                "SELECT id, first_name, last_name, phone, email, loyalty_points, total_spent FROM isk_pos_customers WHERE id = ?"
            );
            $custStmt->execute([$customerId]);

            return Response::success('Customer registered.', [
                'customer' => $custStmt->fetch(PDO::FETCH_ASSOC),
            ], statusCode: 201);
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    /* ==========================================================
       CUSTOMER DETAIL
       GET /pos/customers/{id}  [auth]
       ========================================================== */

    public function show(array $request): string
    {
        try {
            $userId     = (int) ($request['auth']['id'] ?? 0);
            $customerId = (int) ($request['params']['id'] ?? 0);
            $vendor     = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $custStmt = $this->pdo->prepare("
                SELECT c.*, t.name AS tier_name, t.badge_color, t.discount_percent
                FROM isk_pos_customers c
                LEFT JOIN isk_pos_loyalty_tiers t ON t.id = c.loyalty_tier_id
                WHERE c.id = ? AND c.vendor_id = ?
                LIMIT 1
            ");
            $custStmt->execute([$customerId, $vendor['id']]);
            $customer = $custStmt->fetch(PDO::FETCH_ASSOC);
            if (!$customer) return Response::notFound('Customer not found.');

            /* Recent purchases */
            $histStmt = $this->pdo->prepare("
                SELECT o.order_code, o.total, o.payment_method, o.loyalty_points_earned,
                       o.created_at
                FROM isk_pos_orders o
                WHERE o.customer_id = ? AND o.vendor_id = ? AND o.is_voided = 0
                ORDER BY o.created_at DESC
                LIMIT 10
            ");
            $histStmt->execute([$customerId, $vendor['id']]);

            /* Recent loyalty transactions */
            $ltxStmt = $this->pdo->prepare("
                SELECT type, points, balance_after, kes_value, notes, created_at
                FROM isk_pos_loyalty_transactions
                WHERE customer_id = ? AND vendor_id = ?
                ORDER BY created_at DESC
                LIMIT 10
            ");
            $ltxStmt->execute([$customerId, $vendor['id']]);

            return Response::success('Customer fetched.', [
                'customer'             => $customer,
                'recent_purchases'     => $histStmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'loyalty_transactions' => $ltxStmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch customer.');
        }
    }

    /* ==========================================================
       MANUAL LOYALTY ADJUSTMENT
       PATCH /pos/customers/{id}/loyalty  [auth]
       Body: { points (int, positive or negative), notes, created_by }
       ========================================================== */

    public function adjustLoyalty(array $request): string
    {
        try {
            $userId     = (int) ($request['auth']['id'] ?? 0);
            $customerId = (int) ($request['params']['id'] ?? 0);
            $body       = $request['body'] ?? [];
            $vendor     = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            if (!isset($body['points']) || !is_numeric($body['points'])) {
                return Response::badRequest('points (integer, positive or negative) is required.');
            }
            $points = (int) $body['points'];

            $custStmt = $this->pdo->prepare(
                "SELECT id, loyalty_points FROM isk_pos_customers WHERE id = ? AND vendor_id = ? LIMIT 1"
            );
            $custStmt->execute([$customerId, $vendor['id']]);
            $customer = $custStmt->fetch(PDO::FETCH_ASSOC);
            if (!$customer) return Response::notFound('Customer not found.');

            $newBalance = max(0, (int) $customer['loyalty_points'] + $points);
            $this->pdo->prepare(
                "UPDATE isk_pos_customers SET loyalty_points = ? WHERE id = ?"
            )->execute([$newBalance, $customerId]);

            $this->pdo->prepare("
                INSERT INTO isk_pos_loyalty_transactions
                    (vendor_id, customer_id, type, points, balance_after, kes_value, notes, created_by)
                VALUES (?, ?, 'adjustment', ?, ?, 0, ?, ?)
            ")->execute([
                $vendor['id'], $customerId, $points, $newBalance,
                $body['notes'] ?? null,
                $body['created_by'] ?? null,
            ]);

            return Response::success('Loyalty points adjusted.', [
                'customer_id'   => $customerId,
                'points_change' => $points,
                'new_balance'   => $newBalance,
            ]);
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    /**
     * Name of the column that moves when a row changes.
     *
     * Prefers updated_at, because a change that is not a creation, a voided
     * order or an adjusted loyalty balance, has to reach the client too, and
     * created_at never moves for those. Falls back to created_at where the
     * table has no updated_at, which still gives a working incremental pull
     * for new rows.
     *
     * The answer is held for the life of the request; the schema will not
     * change underneath one.
     */
    private static array $changeColumnCache = [];

    private function changeColumn(string $table): string
    {
        if (isset(self::$changeColumnCache[$table])) {
            return self::$changeColumnCache[$table];
        }

        $column = 'created_at';
        try {
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.columns
                 WHERE table_schema = DATABASE()
                   AND table_name = ?
                   AND column_name = 'updated_at'"
            );
            $stmt->execute([$table]);
            if ((int) $stmt->fetchColumn() > 0) {
                $column = 'updated_at';
            }
        } catch (Exception $e) {
            // Leave it at created_at: a working pull beats a failed request.
        }

        return self::$changeColumnCache[$table] = $column;
    }

}
