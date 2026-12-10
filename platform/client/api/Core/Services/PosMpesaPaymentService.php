<?php

/*
 * PosMpesaPaymentService
 *
 * The POS "payments inbox": every confirmed M-Pesa payment a store receives,
 * stored in isk_pos_mpesa_payments and shown to the cashier in the same
 * shape as the M-Pesa confirmation SMS (receipt, amount, name, masked phone,
 * time) so they can pick the payment that belongs to the customer at the
 * counter when several customers have paid.
 *
 * Sources:
 *   stk  STK push confirmed (callback or status query). The POS that sent
 *        the push claims it automatically when its status poll sees
 *        "confirmed"; it only appears in the inbox if that never happened.
 *   c2b  Customer paid the till/paybill directly (C2B confirmation). Only
 *        available to vendors using their own Daraja credentials.
 *
 * A payment can be claimed by one sale only. claim() is atomic, so two
 * cashiers picking the same payment at the same time cannot both succeed.
 */

declare(strict_types=1);

namespace Isokoni\Api\Core\Services;

use PDO;
use Isokoni\Api\Core\Payments\Gateways\VendorMpesaException;

class PosMpesaPaymentService
{
    private const LIST_LIMIT          = 50;
    private const DEFAULT_WINDOW_MINS = 120;
    private const MAX_WINDOW_MINS     = 1440;

    public function __construct(private PDO $pdo)
    {
    }

    // =========================================================
    // RECORDING
    // =========================================================

    /**
     * Record a confirmed STK push. Safe to call more than once for the same
     * checkout (callback after status query, Safaricom retries): the receipt
     * and phone are filled in when they become known.
     */
    public function recordStk(
        int $vendorId,
        string $checkoutRequestId,
        ?string $receipt,
        float $amount,
        ?string $phone,
        ?string $saleNumber,
        ?array $raw = null
    ): void {
        $this->pdo->prepare("
            INSERT INTO isk_pos_mpesa_payments
                (vendor_id, source, trans_id, checkout_request_id, amount,
                 phone, sale_number, paid_at, raw_payload, created_at, updated_at)
            VALUES
                (:vendor_id, 'stk', :trans_id, :checkout_id, :amount,
                 :phone, :sale_number, NOW(), :raw, NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                trans_id    = COALESCE(trans_id, VALUES(trans_id)),
                phone       = COALESCE(phone, VALUES(phone)),
                raw_payload = COALESCE(VALUES(raw_payload), raw_payload),
                updated_at  = NOW()
        ")->execute([
            ':vendor_id'   => $vendorId,
            ':trans_id'    => ($receipt !== null && $receipt !== '') ? $receipt : null,
            ':checkout_id' => $checkoutRequestId,
            ':amount'      => $amount,
            ':phone'       => ($phone !== null && $phone !== '') ? $phone : null,
            ':sale_number' => $saleNumber,
            ':raw'         => $raw !== null ? json_encode($raw) : null,
        ]);
    }

    /**
     * Record a C2B confirmation (customer paid the till/paybill directly).
     * Duplicate confirmations for the same TransID are ignored.
     */
    public function recordC2b(int $vendorId, array $payload): bool
    {
        $transId = trim((string) ($payload['TransID'] ?? ''));
        $amount  = (float) ($payload['TransAmount'] ?? 0);

        if ($transId === '' || $amount <= 0) {
            return false;
        }

        $name = trim(implode(' ', array_filter([
            $payload['FirstName']  ?? '',
            $payload['MiddleName'] ?? '',
            $payload['LastName']   ?? '',
        ], fn ($v) => trim((string) $v) !== '')));

        $stmt = $this->pdo->prepare("
            INSERT IGNORE INTO isk_pos_mpesa_payments
                (vendor_id, source, trans_id, amount, payer_name, phone,
                 bill_ref, shortcode, paid_at, raw_payload, created_at, updated_at)
            VALUES
                (:vendor_id, 'c2b', :trans_id, :amount, :name, :phone,
                 :bill_ref, :shortcode, NOW(), :raw, NOW(), NOW())
        ");
        $stmt->execute([
            ':vendor_id' => $vendorId,
            ':trans_id'  => substr($transId, 0, 40),
            ':amount'    => $amount,
            ':name'      => $name !== '' ? substr($name, 0, 150) : null,
            ':phone'     => substr((string) ($payload['MSISDN'] ?? ''), 0, 40) ?: null,
            ':bill_ref'  => substr((string) ($payload['BillRefNumber'] ?? ''), 0, 60) ?: null,
            ':shortcode' => substr((string) ($payload['BusinessShortCode'] ?? ''), 0, 20) ?: null,
            ':raw'       => json_encode($payload),
        ]);

        return $stmt->rowCount() > 0;
    }

    // =========================================================
    // POS INBOX
    // =========================================================

    /**
     * Recent payments for the picker. Payments matching $amount come first,
     * then newest first.
     */
    public function list(int $vendorId, ?float $amount, int $minutes, bool $includeClaimed): array
    {
        $minutes = $minutes > 0 ? min($minutes, self::MAX_WINDOW_MINS) : self::DEFAULT_WINDOW_MINS;

        $sql = "
            SELECT *
            FROM isk_pos_mpesa_payments
            WHERE vendor_id = :vendor_id
              AND paid_at  >= NOW() - INTERVAL :minutes MINUTE
        ";
        if (!$includeClaimed) {
            $sql .= " AND claimed_at IS NULL";
        }
        $sql .= " ORDER BY (ABS(amount - :amount) < 0.01) DESC, paid_at DESC, id DESC LIMIT " . self::LIST_LIMIT;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':vendor_id' => $vendorId,
            ':minutes'   => $minutes,
            ':amount'    => $amount ?? -1,
        ]);

        return array_map(fn (array $row) => $this->format($row, $amount), $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Lock a payment to a sale.
     *
     * @throws VendorMpesaException when the payment is missing or already used
     */
    public function claim(int $vendorId, int $paymentId, string $saleNumber, int $userId): array
    {
        $saleNumber = substr(trim($saleNumber), 0, 60);
        if ($saleNumber === '') {
            throw new VendorMpesaException('sale_number is required.');
        }

        $stmt = $this->pdo->prepare("
            UPDATE isk_pos_mpesa_payments
            SET claimed_at          = NOW(),
                claimed_sale_number = :sale,
                claimed_by          = :user
            WHERE id         = :id
              AND vendor_id  = :vendor_id
              AND claimed_at IS NULL
        ");
        $stmt->execute([':sale' => $saleNumber, ':user' => $userId, ':id' => $paymentId, ':vendor_id' => $vendorId]);

        $row = $this->find($vendorId, $paymentId);
        if (!$row) {
            throw new VendorMpesaException('Payment not found.');
        }

        if ($stmt->rowCount() === 0 && $row['claimed_sale_number'] !== $saleNumber) {
            throw new VendorMpesaException(
                'This payment has already been used for sale ' . ($row['claimed_sale_number'] ?? 'another sale') . '.'
            );
        }

        return $this->format($row, null);
    }

    /**
     * Undo a claim when the sale was abandoned before it was recorded.
     *
     * @throws VendorMpesaException when the payment is already on a recorded sale
     */
    public function release(int $vendorId, int $paymentId): array
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_pos_mpesa_payments
            SET claimed_at = NULL, claimed_sale_number = NULL, claimed_by = NULL
            WHERE id = ? AND vendor_id = ? AND claimed_order_id IS NULL
        ");
        $stmt->execute([$paymentId, $vendorId]);

        $row = $this->find($vendorId, $paymentId);
        if (!$row) {
            throw new VendorMpesaException('Payment not found.');
        }
        if ($stmt->rowCount() === 0 && $row['claimed_order_id'] !== null) {
            throw new VendorMpesaException('This payment is already on a completed sale and cannot be released.');
        }

        return $this->format($row, null);
    }

    /**
     * Claim the STK payment for the sale that sent the push. Called when the
     * sending POS sees "confirmed", so the payment never shows up in another
     * cashier's picker.
     */
    public function claimForStkSale(int $vendorId, string $checkoutRequestId, ?string $saleNumber, int $userId): void
    {
        $this->pdo->prepare("
            UPDATE isk_pos_mpesa_payments
            SET claimed_at          = NOW(),
                claimed_sale_number = :sale,
                claimed_by          = :user
            WHERE vendor_id           = :vendor_id
              AND checkout_request_id = :checkout
              AND claimed_at IS NULL
        ")->execute([
            ':sale'      => $saleNumber,
            ':user'      => $userId,
            ':vendor_id' => $vendorId,
            ':checkout'  => $checkoutRequestId,
        ]);
    }

    // =========================================================
    // SALE LINKAGE
    // =========================================================

    /**
     * Payment row for a reference (M-Pesa receipt or CheckoutRequestID).
     */
    public function findByReference(int $vendorId, string $reference): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM isk_pos_mpesa_payments
            WHERE vendor_id = ?
              AND (trans_id = ? OR checkout_request_id = ?)
            LIMIT 1
        ");
        $stmt->execute([$vendorId, $reference, $reference]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Attach a recorded POS order to its payment. Returns false when the
     * payment is already attached to a different order.
     */
    public function linkOrder(int $vendorId, string $reference, int $orderId, ?string $saleNumber): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE isk_pos_mpesa_payments
            SET claimed_order_id    = :order_id,
                claimed_at          = COALESCE(claimed_at, NOW()),
                claimed_sale_number = COALESCE(claimed_sale_number, :sale, sale_number)
            WHERE vendor_id = :vendor_id
              AND (trans_id = :ref1 OR checkout_request_id = :ref2)
              AND (claimed_order_id IS NULL OR claimed_order_id = :order_id2)
        ");
        $stmt->execute([
            ':order_id'  => $orderId,
            ':order_id2' => $orderId,
            ':sale'      => $saleNumber,
            ':vendor_id' => $vendorId,
            ':ref1'      => $reference,
            ':ref2'      => $reference,
        ]);

        return $stmt->rowCount() > 0;
    }

    // =========================================================
    // HELPERS
    // =========================================================

    private function find(int $vendorId, int $paymentId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM isk_pos_mpesa_payments WHERE id = ? AND vendor_id = ? LIMIT 1");
        $stmt->execute([$paymentId, $vendorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private function format(array $row, ?float $amount): array
    {
        $receipt = $row['trans_id'] ?: null;
        $phone   = $this->maskPhone($row['phone'] ?? null);
        $name    = $row['payer_name'] ? strtoupper((string) $row['payer_name']) : null;
        $paidAt  = (string) $row['paid_at'];
        $time    = strtotime($paidAt) ?: time();

        $from = trim(($name ?? '') . ' ' . ($phone ?? ''));
        $message = sprintf(
            '%s Confirmed. Ksh%s received%s on %s at %s',
            $receipt ?? 'Receipt pending.',
            number_format((float) $row['amount'], 2),
            $from !== '' ? " from {$from}" : '',
            date('j/n/y', $time),
            date('g:i A', $time)
        );
        if (!empty($row['bill_ref']) && $row['source'] === 'c2b') {
            $message .= ' Account ' . $row['bill_ref'];
        }

        return [
            'id'                  => (int) $row['id'],
            'source'              => $row['source'],
            'reference'           => $receipt ?? $row['checkout_request_id'],
            'mpesa_receipt'       => $receipt,
            'amount'              => (float) $row['amount'],
            'payer_name'          => $name,
            'phone'               => $phone,
            'bill_ref'            => $row['bill_ref'],
            'paid_at'             => $paidAt,
            'sale_number'         => $row['sale_number'],
            'matches_amount'      => $amount !== null && abs((float) $row['amount'] - $amount) < 0.01,
            'claimed'             => $row['claimed_at'] !== null,
            'claimed_sale_number' => $row['claimed_sale_number'],
            'claimed_order_id'    => $row['claimed_order_id'] !== null ? (int) $row['claimed_order_id'] : null,
            'message'             => $message,
        ];
    }

    /**
     * 254712345678 -> 0712***678. Hashed MSISDNs (production C2B) return null.
     */
    private function maskPhone(?string $phone): ?string
    {
        $phone = preg_replace('/[\s\-]/', '', (string) $phone) ?? '';

        if (!preg_match('/^\+?\d{9,12}$/', $phone)) {
            return null;
        }

        $digits = ltrim($phone, '+');
        if (strlen($digits) === 9) {
            $digits = '0' . $digits;
        }
        if (str_starts_with($digits, '254') && strlen($digits) === 12) {
            $digits = '0' . substr($digits, 3);
        }
        if (strlen($digits) !== 10) {
            return null;
        }

        return substr($digits, 0, 4) . '***' . substr($digits, -3);
    }
}
