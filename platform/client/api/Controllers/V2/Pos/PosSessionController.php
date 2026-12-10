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
 * PosSessionController
 *
 * Manages POS till sessions (shifts).
 * On close: computes expected_cash, cash_variance, and upserts daily summary.
 *
 * Routes (Bearer token required):
 *   POST /pos/sessions              open()     open shift
 *   GET  /pos/sessions/current      current()  active session
 *   POST /pos/sessions/{id}/close   close()    close + reconcile
 *   GET  /pos/sessions              history()  past sessions
 *
 * Resolves: Entry 21 (sessions not intuitive, reconciliation unclear)
 *           Entry 16 (daily summary triggers here on close)
 *           Entry 17 (device last_seen_at updated on every call via middleware)
 */
class PosSessionController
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
       LIST TERMINALS
       GET /pos/terminals  [auth]

       Returns the vendor's active terminals so the POS can show a
       picker at session open. Terminals are created/configured on the
       website; the POS only reads them here.
       ========================================================== */
    public function terminals(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $stmt = $this->pdo->prepare("
                SELECT id, name, printer_type, printer_address,
                       paper_width, scanner_type, is_active
                FROM isk_pos_terminals
                WHERE vendor_id = ? AND is_active = 1
                ORDER BY name ASC
            ");
            $stmt->execute([$vendor['id']]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $terminals = array_map(function ($r) {
                return [
                    'id'              => (int) $r['id'],
                    'name'            => $r['name'],
                    'printer_type'    => $r['printer_type'],
                    'printer_address' => $r['printer_address'],
                    'paper_width'     => $r['paper_width'],
                    'scanner_type'    => $r['scanner_type'],
                ];
            }, $rows);

            return Response::success('Terminals fetched.', ['terminals' => $terminals]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch terminals.');
        }
    }

    /* ==========================================================
       OPEN SESSION
       POST /pos/sessions  [auth]
       Body: { opening_float, terminal_label?, device_id?, cashier_name? }
       ========================================================== */

    public function open(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'opening_float' => 'required|numeric',
            ]);
            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $sub = $this->subscription->getCurrent($vendor['id']);
            if (!$sub || !$sub['pos_enabled']) {
                return Response::forbidden('No active POS subscription.', ['plans_url' => '/api/pos/plans']);
            }

            /* Enforce terminal limit */
            $maxTerminals = $sub['plan']['max_terminals'] ?? null;
            if ($maxTerminals !== null) {
                $openCount = $this->pdo->prepare(
                    "SELECT COUNT(*) FROM isk_pos_sessions WHERE vendor_id = ? AND status = 'open'"
                );
                $openCount->execute([$vendor['id']]);
                if ((int) $openCount->fetchColumn() >= (int) $maxTerminals) {
                    return Response::forbidden(
                        "Your plan allows {$maxTerminals} open terminal(s). Close an existing session first.",
                        ['max_terminals' => $maxTerminals, 'upgrade_url' => '/api/pos/plans']
                    );
                }
            }

            // The POS sends the terminal the cashier selected. Verify it belongs
            // to this vendor before storing it, so a session can never be
            // attached to another vendor's terminal.
            $terminalId = null;
            if (!empty($body['terminal_id'])) {
                $tStmt = $this->pdo->prepare(
                    "SELECT id FROM isk_pos_terminals
                     WHERE id = ? AND vendor_id = ? LIMIT 1"
                );
                $tStmt->execute([(int) $body['terminal_id'], $vendor['id']]);
                $found = $tStmt->fetchColumn();
                if ($found !== false) {
                    $terminalId = (int) $found;
                }
            }

            $this->pdo->prepare("
                INSERT INTO isk_pos_sessions
                    (vendor_id, subscription_id, terminal_label, terminal_id,
                     cashier_user_id, opening_float, status, device_id_str, opened_at)
                VALUES (?, ?, ?, ?, ?, ?, 'open', ?, NOW())
            ")->execute([
                $vendor['id'],
                $sub['id'],
                $body['terminal_label'] ?? null,
                $terminalId,
                $body['cashier_user_id'] ?? null,
                (float) $body['opening_float'],
                $body['device_id'] ?? null,
            ]);
            $sessionId = (int) $this->pdo->lastInsertId();

            $this->logEvent($vendor['id'], $body['device_id'] ?? null, 'session_open',
                "Session #{$sessionId} opened — float KES " . number_format((float) $body['opening_float'], 2),
                ['session_id' => $sessionId]);

            return Response::success('Session opened successfully.', [
                'session_id'     => $sessionId,
                'terminal_label' => $body['terminal_label'] ?? 'Terminal 1',
                'opening_float'  => (float) $body['opening_float'],
                'opened_at'      => date('Y-m-d H:i:s'),
                'status'         => 'open',
            ], statusCode: 201);

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    /* ==========================================================
       CURRENT OPEN SESSION
       GET /pos/sessions/current  [auth]
       ========================================================== */

    public function current(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $stmt = $this->pdo->prepare(
                "SELECT * FROM isk_pos_sessions WHERE vendor_id = ? AND status = 'open' ORDER BY opened_at DESC LIMIT 1"
            );
            $stmt->execute([$vendor['id']]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);

            return Response::success('Current session.', ['session' => $session ?: null]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch session.');
        }
    }

    /* ==========================================================
       CLOSE SESSION
       POST /pos/sessions/{id}/close  [auth]
       Body: { closing_cash, cashier_notes? }
       ========================================================== */

    public function close(array $request): string
    {
        try {
            $userId    = (int) ($request['auth']['id'] ?? 0);
            $sessionId = (int) ($request['params']['id'] ?? 0);
            $body      = $request['body'] ?? [];

            if (!isset($body['closing_cash'])) {
                return Response::badRequest('closing_cash is required.');
            }

            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $stmt = $this->pdo->prepare(
                "SELECT * FROM isk_pos_sessions WHERE id = ? AND vendor_id = ? AND status = 'open' LIMIT 1"
            );
            $stmt->execute([$sessionId, $vendor['id']]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$session) return Response::notFound('Open session not found.');

            $closingCash  = (float) $body['closing_cash'];
            $expectedCash = (float) $session['opening_float']
                + (float) $session['total_cash_sales']
                - (float) $session['total_refunds'];
            $cashVariance = round($closingCash - $expectedCash, 2);

            $this->pdo->prepare("
                UPDATE isk_pos_sessions SET
                    status        = 'closed',
                    closing_cash  = ?,
                    expected_cash = ?,
                    cash_variance = ?,
                    cashier_notes = ?,
                    closed_at     = NOW(),
                    updated_at    = NOW()
                WHERE id = ?
            ")->execute([$closingCash, $expectedCash, $cashVariance, $body['cashier_notes'] ?? null, $sessionId]);

            /* Trigger daily summary aggregation */
            $this->upsertDailySummary($vendor['id'], $vendor['store_id'], date('Y-m-d'), $session, $closingCash, $expectedCash, $cashVariance);

            $this->logEvent($vendor['id'], $session['device_id_str'], 'session_close',
                "Session #{$sessionId} closed — variance KES " . number_format($cashVariance, 2),
                ['session_id' => $sessionId, 'cash_variance' => $cashVariance]);

            return Response::success('Session closed.', [
                'session_id'    => $sessionId,
                'closing_cash'  => $closingCash,
                'expected_cash' => $expectedCash,
                'cash_variance' => $cashVariance,
                'variance_note' => $cashVariance > 0 ? 'Overage' : ($cashVariance < 0 ? 'Shortage' : 'Balanced'),
            ]);
        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    /* ==========================================================
       SESSION HISTORY
       GET /pos/sessions  [auth]
       ========================================================== */

    public function history(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            $page    = max(1, (int) ($query['page'] ?? 1));
            $perPage = min(50, (int) ($query['per_page'] ?? 20));
            $offset  = ($page - 1) * $perPage;

            $countStmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM isk_pos_sessions WHERE vendor_id = ?"
            );
            $countStmt->execute([$vendor['id']]);
            $total = (int) $countStmt->fetchColumn();

            $stmt = $this->pdo->prepare("
                SELECT id, terminal_label, status, opening_float, closing_cash,
                       expected_cash, cash_variance, total_cash_sales, total_mpesa_sales,
                       total_card_sales, total_orders, total_items_sold, total_refunds,
                       total_discount_given, cashier_notes, opened_at, closed_at
                FROM isk_pos_sessions
                WHERE vendor_id = ?
                ORDER BY opened_at DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$vendor['id'], $perPage, $offset]);

            return Response::success('Sessions fetched.', [
                'sessions'   => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
                'pagination' => compact('total', 'page', 'perPage'),
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch sessions.');
        }
    }

    /* ==========================================================
       PRIVATE HELPERS
       ========================================================== */

    private function upsertDailySummary(
        int    $vendorId,
        string $storeId,
        string $date,
        array  $session,
        float  $closingCash,
        float  $expectedCash,
        float  $cashVariance
    ): void {
        /* Aggregate all orders for this vendor today */
        $agg = $this->pdo->prepare("
            SELECT
                COALESCE(SUM(subtotal), 0)              AS gross_revenue,
                COALESCE(SUM(discount + loyalty_discount), 0) AS total_discounts,
                COALESCE(SUM(tax_amount), 0)            AS total_tax,
                COUNT(*)                                AS order_count,
                COALESCE(SUM(loyalty_points_earned), 0) AS points_issued,
                COALESCE(SUM(loyalty_points_redeemed), 0) AS points_redeemed,
                COALESCE(SUM(loyalty_discount), 0)      AS loyalty_discount_total,
                COALESCE(SUM(CASE WHEN payment_method='cash' THEN total ELSE 0 END), 0)  AS cash_sales,
                COALESCE(SUM(CASE WHEN payment_method='mpesa' THEN total ELSE 0 END), 0) AS mpesa_sales,
                COALESCE(SUM(CASE WHEN payment_method='card' THEN total ELSE 0 END), 0)  AS card_sales,
                COALESCE(SUM(CASE WHEN is_voided=1 THEN 1 ELSE 0 END), 0)                AS void_count
            FROM isk_pos_orders
            WHERE vendor_id = ? AND DATE(created_at) = ? AND is_voided = 0
        ");
        $agg->execute([$vendorId, $date]);
        $data = $agg->fetch(PDO::FETCH_ASSOC);

        $refAgg = $this->pdo->prepare("
            SELECT COALESCE(SUM(total_refunded), 0) AS total_refunds, COUNT(*) AS refund_count
            FROM isk_pos_refunds r
            INNER JOIN isk_pos_orders o ON o.id = r.order_id
            WHERE o.vendor_id = ? AND DATE(r.created_at) = ?
        ");
        $refAgg->execute([$vendorId, $date]);
        $refData = $refAgg->fetch(PDO::FETCH_ASSOC);

        $netRevenue  = (float) $data['gross_revenue'] - (float) $data['total_discounts'] - (float) $refData['total_refunds'];

        $this->pdo->prepare("
            INSERT INTO isk_pos_daily_summaries
                (vendor_id, store_id, summary_date, gross_revenue, total_discounts,
                 total_refunds, net_revenue, total_tax, cash_sales, mpesa_sales,
                 card_sales, order_count, refund_count, void_count,
                 loyalty_points_issued, loyalty_points_redeemed, loyalty_discount_total,
                 session_count, total_opening_float, total_closing_cash, cash_variance,
                 generated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                gross_revenue           = VALUES(gross_revenue),
                total_discounts         = VALUES(total_discounts),
                total_refunds           = VALUES(total_refunds),
                net_revenue             = VALUES(net_revenue),
                total_tax               = VALUES(total_tax),
                cash_sales              = VALUES(cash_sales),
                mpesa_sales             = VALUES(mpesa_sales),
                card_sales              = VALUES(card_sales),
                order_count             = VALUES(order_count),
                refund_count            = VALUES(refund_count),
                void_count              = VALUES(void_count),
                loyalty_points_issued   = VALUES(loyalty_points_issued),
                loyalty_points_redeemed = VALUES(loyalty_points_redeemed),
                loyalty_discount_total  = VALUES(loyalty_discount_total),
                session_count           = session_count + 1,
                total_opening_float     = total_opening_float + VALUES(total_opening_float),
                total_closing_cash      = total_closing_cash + VALUES(total_closing_cash),
                cash_variance           = cash_variance + VALUES(cash_variance),
                generated_at            = NOW()
        ")->execute([
            $vendorId, $storeId, $date,
            $data['gross_revenue'], $data['total_discounts'],
            $refData['total_refunds'], $netRevenue, $data['total_tax'],
            $data['cash_sales'], $data['mpesa_sales'], $data['card_sales'],
            $data['order_count'], $refData['refund_count'], $data['void_count'],
            $data['points_issued'], $data['points_redeemed'], $data['loyalty_discount_total'],
            (float) $session['opening_float'], $closingCash, $cashVariance,
        ]);
    }

    private function logEvent(int $vendorId, ?string $deviceId, string $type, string $desc, array $meta = []): void
    {
        try {
            $this->pdo->prepare("
                INSERT INTO isk_pos_system_logs (vendor_id, device_id, event_type, description, meta)
                VALUES (?, ?, ?, ?, ?)
            ")->execute([$vendorId, $deviceId, $type, $desc, json_encode($meta)]);
        } catch (Exception) {
            /* Non-fatal */
        }
    }
}
