<?php

/*
 * PosMpesaController
 *
 * STK push initiation and payment status polling for the POS app.
 *
 * Routes (POS bearer token required):
 *   POST /pos/mpesa/stk-push          push()
 *   GET  /pos/mpesa/stk-status/{ref}  status()
 *   GET  /pos/mpesa/payments           payments()  payments inbox for the picker
 *   POST /pos/mpesa/payments/{id}/claim    claim()   lock a payment to a sale
 *   POST /pos/mpesa/payments/{id}/release  release() undo an unused claim
 *
 * Flow:
 *   1. Cashier enters the customer's phone and taps "Send STK".
 *   2. App calls POST /pos/mpesa/stk-push with { phone, amount, sale_number }.
 *   3. VendorMpesaGateway::forVendor() picks the vendor's mode:
 *        own_credentials    vendor Daraja app, money to vendor shortcode
 *        isokoni_shortcode  Isokoni Daraja app, PartyB = vendor till/paybill
 *      and the CheckoutRequestID is stored in isk_pos_stk_requests.
 *   4. App polls GET /pos/mpesa/stk-status/{checkout_request_id} every 3 s
 *      until status is "confirmed" or "failed".
 *   5. Safaricom posts the result to /api/v1/webhooks/pos/mpesa/{vendor_id}/{sig},
 *      handled by PaymentWebhookController::posMpesa().
 *   6. If the callback has not arrived after STATUS_QUERY_AFTER seconds, status()
 *      asks Safaricom directly (STK Push Query), at most once every
 *      STATUS_QUERY_INTERVAL seconds, so the POS is never stuck on "pending".
 *   7. App records the sale via POST /pos/orders with payment_method "mpesa"
 *      and mpesa_reference set to the receipt (or the checkout_request_id).
 *
 * Picking a payment when several customers have paid:
 *   Every confirmed payment is stored in the payments inbox
 *   (PosMpesaPaymentService). When the sending POS sees "confirmed" the
 *   payment is claimed for its sale automatically. Anything unclaimed (STK
 *   pushes the POS lost track of, and direct till/paybill payments for
 *   own-credentials vendors) is listed by GET /pos/mpesa/payments?amount=...,
 *   shown like the M-Pesa SMS. The cashier picks one, the app calls claim(),
 *   then records the sale with mpesa_reference = the returned reference.
 */

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Pos;

use PDO;
use Throwable;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Core\Payments\Gateways\VendorMpesaGateway;
use Isokoni\Api\Core\Payments\Gateways\VendorMpesaException;
use Isokoni\Api\Core\Services\PosMpesaPaymentService;

class PosMpesaController
{
    private const STATUS_QUERY_AFTER    = 20;
    private const STATUS_QUERY_INTERVAL = 10;
    private const PENDING_EXPIRY        = 180;

    private PDO    $pdo;
    private Vendor $vendor;
    private PosMpesaPaymentService $payments;

    public function __construct(PDO $pdo)
    {
        $this->pdo      = $pdo;
        $this->vendor   = new Vendor($pdo);
        $this->payments = new PosMpesaPaymentService($pdo);
    }

    /*
     * POST /pos/mpesa/stk-push
     *
     * Body:
     *   phone        customer M-Pesa phone, e.g. 0712345678
     *   amount       amount in KSh (rounded to whole shillings)
     *   sale_number  local sale number for reference
     *
     * Returns:
     *   { checkout_request_id, merchant_request_id, phone, amount, mode, party_b }
     */
    public function push(array $request): string
    {
        try {
            $body = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'phone'       => 'required',
                'amount'      => 'required',
                'sale_number' => 'required',
            ]);

            if (!$validation['valid']) {
                return Response::validationError(
                    'phone, amount and sale_number are required.',
                    array_keys($validation['errors'])
                );
            }

            $vendor = $this->vendor->findByUserId((int) ($request['auth']['id'] ?? 0));
            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $vendorId   = (int) $vendor['id'];
            $amount     = round((float) $body['amount']);
            $saleNumber = substr(trim((string) $body['sale_number']), 0, 60);

            if ($amount < 1) {
                return Response::badRequest('Amount must be at least KSh 1.');
            }

            $gateway = VendorMpesaGateway::forVendor($this->pdo, $vendorId);
            $result  = $gateway->pushDirect([
                'phone'       => (string) $body['phone'],
                'amount'      => $amount,
                'sale_number' => $saleNumber,
            ]);

            $this->pdo->prepare("
                INSERT INTO isk_pos_stk_requests
                    (vendor_id, mode, checkout_request_id, merchant_request_id,
                     sale_number, phone, amount, party_b, status, created_at, updated_at)
                VALUES
                    (:vendor_id, :mode, :checkout_id, :merchant_id,
                     :sale_number, :phone, :amount, :party_b, 'pending', NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    sale_number = VALUES(sale_number),
                    updated_at  = NOW()
            ")->execute([
                ':vendor_id'   => $vendorId,
                ':mode'        => $result['mode'],
                ':checkout_id' => $result['checkout_request_id'],
                ':merchant_id' => $result['merchant_request_id'],
                ':sale_number' => $saleNumber,
                ':phone'       => $result['phone'],
                ':amount'      => $amount,
                ':party_b'     => $result['party_b'],
            ]);

            return Response::success('STK push sent. Ask the customer to enter their M-Pesa PIN.', [
                'checkout_request_id' => $result['checkout_request_id'],
                'merchant_request_id' => $result['merchant_request_id'],
                'phone'               => $result['phone'],
                'amount'              => $amount,
                'mode'                => $result['mode'],
                'party_b'             => $result['party_b'],
            ]);
        } catch (VendorMpesaException $e) {
            return Response::badRequest($e->getMessage());
        } catch (Throwable $e) {
            error_log('[PosMpesaController::push] ' . $e->getMessage());
            return Response::serverError('STK push failed. Try again.');
        }
    }

    /*
     * GET /pos/mpesa/stk-status/{ref}
     *
     * Returns:
     *   { status: pending|confirmed|failed, mpesa_receipt, result_desc, amount, phone }
     *
     * mpesa_receipt can be null on "confirmed" when the result came from the
     * status query rather than the callback; the checkout_request_id is then
     * the payment reference until the callback fills in the receipt.
     */
    public function status(array $request): string
    {
        try {
            $ref = trim((string) ($request['params']['ref'] ?? ''));
            if ($ref === '') {
                return Response::badRequest('checkout_request_id is required.');
            }

            $vendor = $this->vendor->findByUserId((int) ($request['auth']['id'] ?? 0));
            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }
            $vendorId = (int) $vendor['id'];

            $row = $this->loadRequest($ref, $vendorId);
            if (!$row) {
                return Response::notFound('STK request not found.');
            }

            if ($row['status'] === 'pending' && (int) $row['age_seconds'] >= self::STATUS_QUERY_AFTER) {
                $row = $this->resolveWithQuery($row, $ref, $vendorId);
            }

            if ($row['status'] === 'confirmed') {
                try {
                    $this->payments->claimForStkSale($vendorId, $ref, $row['sale_number'], (int) ($request['auth']['id'] ?? 0));
                } catch (Throwable $e) {
                    error_log('[PosMpesaController::status] claim skipped: ' . $e->getMessage());
                }
            }

            return Response::success('STK status.', [
                'status'              => $row['status'],
                'mpesa_receipt'       => $row['mpesa_receipt'],
                'result_desc'         => $row['result_desc'],
                'amount'              => (float) $row['amount'],
                'phone'               => $row['phone'],
                'checkout_request_id' => $ref,
            ]);
        } catch (Throwable $e) {
            error_log('[PosMpesaController::status] ' . $e->getMessage());
            return Response::serverError('Could not fetch STK status.');
        }
    }

    /*
     * GET /pos/mpesa/payments
     *
     * Query:
     *   amount           sale total; matching payments are listed first
     *   minutes          look-back window, default 120, max 1440
     *   include_claimed  1 to also show payments already used
     *
     * Returns { payments: [ { id, source, reference, mpesa_receipt, amount,
     *   payer_name, phone, paid_at, matches_amount, claimed, message } ] }
     */
    public function payments(array $request): string
    {
        try {
            $vendor = $this->vendor->findByUserId((int) ($request['auth']['id'] ?? 0));
            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $query  = $request['query'] ?? [];
            $amount = isset($query['amount']) && is_numeric($query['amount']) ? (float) $query['amount'] : null;

            $list = $this->payments->list(
                (int) $vendor['id'],
                $amount,
                (int) ($query['minutes'] ?? 0),
                !empty($query['include_claimed'])
            );

            return Response::success('M-Pesa payments.', [
                'payments'      => $list,
                'exact_matches' => count(array_filter($list, fn ($p) => $p['matches_amount'])),
            ]);
        } catch (Throwable $e) {
            error_log('[PosMpesaController::payments] ' . $e->getMessage());
            return Response::serverError('Could not load M-Pesa payments.');
        }
    }

    /*
     * POST /pos/mpesa/payments/{id}/claim
     *
     * Body: { sale_number }
     * Returns the payment with "reference" to send as mpesa_reference on
     * POST /pos/orders. Responds 409 when another sale already used it.
     */
    public function claim(array $request): string
    {
        try {
            $userId = (int) ($request['auth']['id'] ?? 0);
            $vendor = $this->vendor->findByUserId($userId);
            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $payment = $this->payments->claim(
                (int) $vendor['id'],
                (int) ($request['params']['id'] ?? 0),
                (string) ($request['body']['sale_number'] ?? ''),
                $userId
            );

            return Response::success('Payment selected for this sale.', $payment);
        } catch (VendorMpesaException $e) {
            return str_contains($e->getMessage(), 'already been used')
                ? Response::conflict($e->getMessage())
                : Response::badRequest($e->getMessage());
        } catch (Throwable $e) {
            error_log('[PosMpesaController::claim] ' . $e->getMessage());
            return Response::serverError('Could not select this payment.');
        }
    }

    /*
     * POST /pos/mpesa/payments/{id}/release
     *
     * Puts a claimed payment back in the inbox when the sale was cancelled
     * before it was recorded.
     */
    public function release(array $request): string
    {
        try {
            $vendor = $this->vendor->findByUserId((int) ($request['auth']['id'] ?? 0));
            if (!$vendor) {
                return Response::notFound('Vendor profile not found.');
            }

            $payment = $this->payments->release((int) $vendor['id'], (int) ($request['params']['id'] ?? 0));

            return Response::success('Payment released.', $payment);
        } catch (VendorMpesaException $e) {
            return Response::badRequest($e->getMessage());
        } catch (Throwable $e) {
            error_log('[PosMpesaController::release] ' . $e->getMessage());
            return Response::serverError('Could not release this payment.');
        }
    }

    // =========================================================
    // HELPERS
    // =========================================================

    private function loadRequest(string $ref, int $vendorId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT status, mpesa_receipt, result_desc, amount, phone, sale_number,
                   TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age_seconds,
                   CASE WHEN last_queried_at IS NULL THEN NULL
                        ELSE TIMESTAMPDIFF(SECOND, last_queried_at, NOW()) END AS since_query
            FROM   isk_pos_stk_requests
            WHERE  checkout_request_id = ?
              AND  vendor_id           = ?
            LIMIT  1
        ");
        $stmt->execute([$ref, $vendorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private function resolveWithQuery(array $row, string $ref, int $vendorId): array
    {
        if ($row['since_query'] !== null && (int) $row['since_query'] < self::STATUS_QUERY_INTERVAL) {
            return $row;
        }

        $this->pdo->prepare(
            "UPDATE isk_pos_stk_requests SET last_queried_at = NOW() WHERE checkout_request_id = ? AND vendor_id = ?"
        )->execute([$ref, $vendorId]);

        try {
            $result = VendorMpesaGateway::forVendor($this->pdo, $vendorId)->queryStatus($ref);
        } catch (VendorMpesaException) {
            $result = ['state' => 'pending', 'desc' => ''];
        }

        if ($result['state'] === 'pending') {
            if ((int) $row['age_seconds'] >= self::PENDING_EXPIRY) {
                $result = ['state' => 'failed', 'desc' => 'No response from customer. Send the STK push again.'];
            } else {
                return $row;
            }
        }

        $this->pdo->prepare("
            UPDATE isk_pos_stk_requests
            SET status      = ?,
                result_desc = ?,
                updated_at  = NOW()
            WHERE checkout_request_id = ?
              AND vendor_id           = ?
              AND status              = 'pending'
        ")->execute([$result['state'], substr((string) $result['desc'], 0, 255), $ref, $vendorId]);

        if ($result['state'] === 'confirmed') {
            try {
                $this->payments->recordStk($vendorId, $ref, null, (float) $row['amount'], $row['phone'], $row['sale_number']);
            } catch (Throwable $e) {
                error_log('[PosMpesaController::status] inbox record skipped: ' . $e->getMessage());
            }

            $this->pdo->prepare("
                UPDATE isk_pos_orders
                SET payment_status = 'paid'
                WHERE vendor_id       = ?
                  AND mpesa_reference = ?
                  AND payment_status  = 'pending'
            ")->execute([$vendorId, $ref]);
        }

        return $this->loadRequest($ref, $vendorId) ?? $row;
    }
}
