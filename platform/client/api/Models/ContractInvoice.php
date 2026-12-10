<?php

declare(strict_types=1);

namespace Isokoni\Api\Models;

use PDO;

/**
 * --------------------------------------------------------------------------
 * ContractInvoice Model
 * --------------------------------------------------------------------------
 *
 * Tables:
 *   isk_contract_invoices
 *     id, contract_id, order_id, invoice_number (UNIQUE), issue_date,
 *     due_date, total_amount, currency, status (unpaid|paid|overdue|cancelled),
 *     notes, created_at
 *
 *   isk_contract_invoice_items
 *     id, invoice_id, product_id, description, quantity, unit_price,
 *     total (GENERATED ALWAYS AS quantity * unit_price — do NOT insert this column)
 *
 * IMPORTANT:
 *   isk_contract_invoice_items.total is GENERATED — never include it in INSERT.
 *   MySQL computes it automatically as (quantity * unit_price).
 *
 * Invoice number format: INV-{contract_ref}-{timestamp}
 * e.g., INV-CTR202508050C-1754377034
 *
 */
class ContractInvoice
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ==========================================================
    // GET INVOICES FOR AN ORDER
    // GET /contract/orders/{id}/invoices  [auth]
    // ==========================================================

    public function getByOrder(int $orderId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                i.id, i.invoice_number, i.issue_date, i.due_date,
                i.total_amount, i.currency, i.status, i.notes, i.created_at
            FROM isk_contract_invoices i
            WHERE i.order_id = ?
            ORDER BY i.created_at DESC
        ");
        $stmt->execute([$orderId]);
        $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // -------------------
        // Attach line items to each invoice
        // -------------------

        foreach ($invoices as &$invoice) {
            $itemStmt = $this->pdo->prepare("
                SELECT
                    ii.id, ii.description, ii.quantity, ii.unit_price, ii.total,
                    p.name AS product_name, p.slug AS product_slug
                FROM isk_contract_invoice_items ii
                LEFT JOIN isk_products p ON p.id = ii.product_id
                WHERE ii.invoice_id = ?
                ORDER BY ii.id ASC
            ");
            $itemStmt->execute([$invoice['id']]);

            $invoice['items'] = array_map(function (array $item): array {
                return [
                    'id'           => (int) $item['id'],
                    'description'  => $item['description'],
                    'product_name' => $item['product_name'] ?? null,
                    'product_slug' => $item['product_slug'] ?? null,
                    'quantity'     => (int) $item['quantity'],
                    'unit_price'   => (float) $item['unit_price'],
                    'total'        => (float) $item['total'],
                ];
            }, $itemStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);

            $invoice['total_amount'] = (float) $invoice['total_amount'];
        }
        unset($invoice);

        return $invoices;
    }

    // ==========================================================
    // GENERATE INVOICE FROM ORDER (called after payment)
    // ==========================================================

    /**
     * Creates an invoice + invoice items for a contract order.
     * Called automatically after payment is confirmed.
     *
     * @param int    $contractId
     * @param int    $orderId
     * @param string $contractRef   e.g. CTR202508050C
     * @param array  $orderItems    From ContractOrder::findByIdAndUser()['items']
     * @param float  $totalAmount
     * @param int    $dueDays       Days until invoice is due (default 30)
     * @return int   Invoice ID
     */
    public function generateFromOrder(
        int    $contractId,
        int    $orderId,
        string $contractRef,
        array  $orderItems,
        float  $totalAmount,
        int    $dueDays = 30
    ): int {

        $this->pdo->beginTransaction();

        try {

            // -------------------
            // Build invoice number
            // -------------------

            $invoiceNumber = 'INV-' . $contractRef . '-' . time();
            $issueDate     = date('Y-m-d');
            $dueDate       = date('Y-m-d', strtotime("+{$dueDays} days"));

            // -------------------
            // Insert invoice header
            // -------------------

            $invStmt = $this->pdo->prepare("
                INSERT INTO isk_contract_invoices
                    (contract_id, order_id, invoice_number, issue_date, due_date,
                     total_amount, currency, status)
                VALUES
                    (:contract_id, :order_id, :invoice_number, :issue_date, :due_date,
                     :total_amount, 'KES', 'unpaid')
            ");

            $invStmt->execute([
                ':contract_id'    => $contractId,
                ':order_id'       => $orderId,
                ':invoice_number' => $invoiceNumber,
                ':issue_date'     => $issueDate,
                ':due_date'       => $dueDate,
                ':total_amount'   => $totalAmount,
            ]);

            $invoiceId = (int) $this->pdo->lastInsertId();

            // -------------------
            // Insert invoice items
            // NOTE: Do NOT include 'total' column — it is GENERATED
            // -------------------

            $itemStmt = $this->pdo->prepare("
                INSERT INTO isk_contract_invoice_items
                    (invoice_id, product_id, description, quantity, unit_price)
                VALUES
                    (:invoice_id, :product_id, :description, :quantity, :unit_price)
            ");

            foreach ($orderItems as $item) {
                $itemStmt->execute([
                    ':invoice_id'  => $invoiceId,
                    ':product_id'  => $item['product_id'],
                    ':description' => $item['product_name'] ?? 'Product',
                    ':quantity'    => $item['quantity'],
                    ':unit_price'  => $item['unit_price'],
                ]);
            }

            $this->pdo->commit();

            return $invoiceId;

        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ==========================================================
    // MARK INVOICE AS PAID
    // ==========================================================

    public function markPaid(int $invoiceId): void
    {
        $this->pdo->prepare("
            UPDATE isk_contract_invoices
            SET status = 'paid'
            WHERE id = ?
        ")->execute([$invoiceId]);
    }

    // ==========================================================
    // CHECK IF ORDER ALREADY HAS AN INVOICE
    // ==========================================================

    public function existsForOrder(int $orderId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM isk_contract_invoices WHERE order_id = ?"
        );
        $stmt->execute([$orderId]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
