<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Models\Vendor;

/*
 * VendorPosAnalyticsController
 *
 * Reads from isk_pos_daily_summaries.
 * Fixes Entry 16 — P&L report reads 0 (summaries now written on session close).
 *
 * Routes:
 *   GET /vendor/pos/analytics
 *   Query: ?date_from=YYYY-MM-DD&date_to=YYYY-MM-DD&period=today|week|month|custom
 */
class VendorPosAnalyticsController
{
    private PDO    $pdo;
    private Vendor $vendor;

    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->vendor = new Vendor($pdo);
    }

    public function index(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) return Response::notFound('Vendor profile not found.');

            [$dateFrom, $dateTo] = $this->resolveDateRange($query);

            /* Aggregate summaries */
            $stmt = $this->pdo->prepare("
                SELECT
                    COALESCE(SUM(gross_revenue), 0)         AS gross_revenue,
                    COALESCE(SUM(total_discounts), 0)       AS total_discounts,
                    COALESCE(SUM(total_refunds), 0)         AS total_refunds,
                    COALESCE(SUM(net_revenue), 0)           AS net_revenue,
                    COALESCE(SUM(total_tax), 0)             AS total_tax,
                    COALESCE(SUM(cash_sales), 0)            AS cash_sales,
                    COALESCE(SUM(mpesa_sales), 0)           AS mpesa_sales,
                    COALESCE(SUM(card_sales), 0)            AS card_sales,
                    COALESCE(SUM(order_count), 0)           AS order_count,
                    COALESCE(SUM(refund_count), 0)          AS refund_count,
                    COALESCE(SUM(void_count), 0)            AS void_count,
                    COALESCE(SUM(loyalty_points_issued), 0) AS loyalty_points_issued,
                    COALESCE(SUM(loyalty_points_redeemed), 0) AS loyalty_points_redeemed,
                    COALESCE(SUM(gross_profit), 0)          AS gross_profit,
                    COALESCE(SUM(cash_variance), 0)         AS cash_variance,
                    COUNT(*)                                 AS days_with_data
                FROM isk_pos_daily_summaries
                WHERE vendor_id = ? AND summary_date BETWEEN ? AND ?
            ");
            $stmt->execute([$vendor['id'], $dateFrom, $dateTo]);
            $summary = $stmt->fetch(PDO::FETCH_ASSOC);

            /* Daily breakdown */
            $dailyStmt = $this->pdo->prepare("
                SELECT summary_date, gross_revenue, net_revenue, order_count,
                       cash_sales, mpesa_sales, card_sales, total_refunds,
                       loyalty_discount_total, gross_profit
                FROM isk_pos_daily_summaries
                WHERE vendor_id = ? AND summary_date BETWEEN ? AND ?
                ORDER BY summary_date ASC
            ");
            $dailyStmt->execute([$vendor['id'], $dateFrom, $dateTo]);

            return Response::success('Analytics summary.', [
                'date_from'     => $dateFrom,
                'date_to'       => $dateTo,
                'summary'       => $summary,
                'daily'         => $dailyStmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            ]);
        } catch (Exception $e) {
            return Response::serverError('Failed to fetch analytics.');
        }
    }

    private function resolveDateRange(array $query): array
    {
        $period = $query['period'] ?? 'month';
        return match ($period) {
            'today'  => [date('Y-m-d'), date('Y-m-d')],
            'week'   => [date('Y-m-d', strtotime('monday this week')), date('Y-m-d')],
            'month'  => [date('Y-m-01'), date('Y-m-d')],
            default  => [
                $query['date_from'] ?? date('Y-m-01'),
                $query['date_to']   ?? date('Y-m-d'),
            ],
        };
    }
}
