<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Contract;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\ContractOrder;
use Isokoni\Api\Models\ContractPayment;
use Isokoni\Api\Models\ContractInvoice;
use Isokoni\Api\Core\Services\MpesaService;

/**
 * --------------------------------------------------------------------------
 * ContractPaymentController
 * --------------------------------------------------------------------------
 *
 * Handles payment initiation for contract orders and invoice retrieval.
 *
 * Routes (all require auth):
 *   POST /api/v2/contract/orders/{id}/pay/mpesa            → mpesa()
 *   POST /api/v2/contract/orders/{id}/pay/cash-on-delivery → cashOnDelivery()
 *   GET  /api/v2/contract/orders/{id}/invoices             → invoices()
 *
 * {id} = isk_contract_orders.id
 *
 * M-Pesa Flow:
 *   1. Client POSTs phone number
 *   2. STK push is initiated via MpesaService
 *   3. Payment record created in isk_contract_payments (status = pending)
 *   4. reference = M-Pesa CheckoutRequestID
 *   5. Client polls GET /contract/orders/{id}/invoices or payment status
 *   6. M-Pesa callback (webhook) must be extended to:
 *      - Look up isk_contract_payments by reference
 *      - Update payment status → paid
 *      - Update isk_contract_orders.payment_status → paid
 *      - Generate invoice if not already exists
 *
 * COD Flow:
 *   1. Client confirms COD
 *   2. Payment record created (status = pending — paid on delivery)
 *   3. Invoice generated immediately
 *
 * WEBHOOK EXTENSION NEEDED:
 *   Add to Webhooks/PaymentWebhookController.php:
 *     1. After handling isk_orders, also check isk_contract_payments by reference
 *     2. If found: update payment + order status + generate invoice
 *
 * Related Models:
 *   ContractOrder.php, ContractPayment.php, ContractInvoice.php
 *
 * Related Tables:
 *   isk_contract_orders, isk_contract_payments,
 *   isk_contract_payment_logs, isk_contract_invoices,
 *   isk_contract_invoice_items, isk_payment_methods
 *
 */
class ContractPaymentController
{
    private PDO $pdo;
    private ContractOrder $order;
    private ContractPayment $payment;
    private ContractInvoice $invoice;

    public function __construct(PDO $pdo)
    {
        $this->pdo     = $pdo;
        $this->order   = new ContractOrder($pdo);
        $this->payment = new ContractPayment($pdo);
        $this->invoice = new ContractInvoice($pdo);
    }

    // ==========================================================
    // M-PESA PAYMENT
    // POST /contract/orders/{id}/pay/mpesa  [auth]
    // ==========================================================

    public function mpesa(array $request): string
    {
        try {

            $userId  = (int) ($request['auth']['id'] ?? 0);
            $orderId = (int) ($request['params']['id'] ?? 0);
            $body    = $request['body'] ?? [];

            if ($orderId <= 0) {
                return Response::badRequest('Invalid order ID.');
            }

            // -------------------
            // Validate phone
            // -------------------

            $validation = Validator::validate($body, [
                'phone' => 'required|min:9',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Phone number is required.', array_keys($validation['errors']));
            }

            // -------------------
            // Fetch and verify order ownership
            // -------------------

            $order = $this->order->findForPayment($orderId, $userId);

            if (!$order) {
                return Response::notFound('Contract order not found.');
            }

            if ($order['payment_status'] === 'paid') {
                return Response::badRequest('This order has already been paid.');
            }

            // -------------------
            // Format phone for M-Pesa
            // -------------------

            $phone = $this->formatPhone($body['phone']);

            if (!$phone) {
                return Response::badRequest('Invalid phone number. Use format: 07XXXXXXXX or 254XXXXXXXXX');
            }

            // -------------------
            // Get M-Pesa method ID
            // -------------------

            $methodId = $this->payment->getMethodIdBySlug('mpesa');

            // -------------------
            // Initiate M-Pesa STK Push
            // -------------------

            $mpesa = new MpesaService();

            $result = $mpesa->stkPush(
                phone:       $phone,
                amount:      (float) $order['total_amount'],
                reference:   $order['order_reference'],
                description: 'Isokoni Contract Payment'
            );

            if (!($result['success'] ?? false)) {
                return Response::badRequest(
                    'M-Pesa payment initiation failed. Please try again.',
                    ['mpesa_error' => $result['error'] ?? 'Unknown error']
                );
            }

            $checkoutRequestId = $result['data']['CheckoutRequestID'] ?? null;

            // -------------------
            // Create payment record
            // -------------------

            $paymentId = $this->payment->create([
                'contract_id' => (int) $order['contract_id'],
                'order_id'    => $orderId,
                'user_id'     => $userId,
                'amount'      => (float) $order['total_amount'],
                'currency'    => 'KES',
                'method_id'   => $methodId,
                'reference'   => $checkoutRequestId,
                'status'      => 'pending',
                'notes'       => 'M-Pesa STK Push initiated',
            ]);

            // -------------------
            // Log initiation
            // -------------------

            $this->payment->logGatewayResponse(
                $paymentId,
                'created',
                json_encode($result['data'] ?? [])
            );

            return Response::success(
                'M-Pesa STK push sent. Please check your phone to complete payment.',
                [
                    'payment_id'          => $paymentId,
                    'checkout_request_id' => $checkoutRequestId,
                    'order_reference'     => $order['order_reference'],
                    'amount'              => (float) $order['total_amount'],
                    'phone'               => $phone,
                ]
            );

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // CASH ON DELIVERY
    // POST /contract/orders/{id}/pay/cash-on-delivery  [auth]
    // ==========================================================

    public function cashOnDelivery(array $request): string
    {
        try {

            $userId  = (int) ($request['auth']['id'] ?? 0);
            $orderId = (int) ($request['params']['id'] ?? 0);

            if ($orderId <= 0) {
                return Response::badRequest('Invalid order ID.');
            }

            // -------------------
            // Fetch and verify order
            // -------------------

            $order = $this->order->findForPayment($orderId, $userId);

            if (!$order) {
                return Response::notFound('Contract order not found.');
            }

            if ($order['payment_status'] === 'paid') {
                return Response::badRequest('This order has already been paid.');
            }

            // -------------------
            // Get COD method ID
            // -------------------

            $methodId = $this->payment->getMethodIdBySlug('cash_on_delivery');

            // -------------------
            // Create payment record (status = pending — paid on delivery)
            // -------------------

            $paymentId = $this->payment->create([
                'contract_id' => (int) $order['contract_id'],
                'order_id'    => $orderId,
                'user_id'     => $userId,
                'amount'      => (float) $order['total_amount'],
                'currency'    => 'KES',
                'method_id'   => $methodId,
                'reference'   => 'COD-' . $order['order_reference'],
                'status'      => 'pending',
                'notes'       => 'Cash on Delivery — payment collected on delivery',
            ]);

            // -------------------
            // Generate invoice immediately for COD
            // (physical invoice goes with the delivery)
            // -------------------

            $fullOrder = $this->order->findByIdAndUser($orderId, $userId);

            if ($fullOrder && !$this->invoice->existsForOrder($orderId)) {

                $this->invoice->generateFromOrder(
                    contractId:   (int) $order['contract_id'],
                    orderId:      $orderId,
                    contractRef:  $fullOrder['contract_reference'] ?? 'CTR',
                    orderItems:   $fullOrder['items'],
                    totalAmount:  (float) $order['total_amount']
                );
            }

            return Response::success(
                'Cash on Delivery confirmed. Your order will be delivered with a physical invoice.',
                [
                    'payment_id'     => $paymentId,
                    'order_reference'=> $order['order_reference'],
                    'amount'         => (float) $order['total_amount'],
                    'payment_status' => 'pending',
                    'payment_method' => 'cash_on_delivery',
                ]
            );

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // INVOICES FOR AN ORDER
    // GET /contract/orders/{id}/invoices  [auth]
    // ==========================================================

    public function invoices(array $request): string
    {
        try {

            $userId  = (int) ($request['auth']['id'] ?? 0);
            $orderId = (int) ($request['params']['id'] ?? 0);

            if ($orderId <= 0) {
                return Response::badRequest('Invalid order ID.');
            }

            // -------------------
            // Verify order ownership (joins through contract to user)
            // -------------------

            $order = $this->order->findForPayment($orderId, $userId);

            if (!$order) {
                return Response::notFound('Contract order not found.');
            }

            $invoices = $this->invoice->getByOrder($orderId);

            return Response::success('Invoices fetched successfully.', [
                'order_id'        => $orderId,
                'order_reference' => $order['order_reference'],
                'total_amount'    => (float) $order['total_amount'],
                'invoices'        => $invoices,
                'invoice_count'   => count($invoices),
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch invoices.');
        }
    }

    // ==========================================================
    // PAYMENT STATUS (for client-side polling after M-Pesa STK push)
    // GET /contract/orders/{id}/payment-status  [auth]
    //
    // isk_contract_orders.payment_status has no 'failed' value (only
    // unpaid|partially_paid|paid|refunded — a failed attempt must never
    // block retrying), so this also surfaces the latest payment attempt's
    // own status (pending|paid|failed|cancelled|refunded) separately.
    // ==========================================================

    public function status(array $request): string
    {
        try {

            $userId  = (int) ($request['auth']['id'] ?? 0);
            $orderId = (int) ($request['params']['id'] ?? 0);

            if ($orderId <= 0) {
                return Response::badRequest('Invalid order ID.');
            }

            $order = $this->order->findForPayment($orderId, $userId);

            if (!$order) {
                return Response::notFound('Contract order not found.');
            }

            $latestPayment = $this->payment->findLatestByOrder($orderId);

            // Already resolved — no need to re-query M-Pesa. Also skip for
            // COD references ('COD-...') — those aren't Safaricom checkout
            // request IDs, so querying M-Pesa with one would just fail.
            if ($order['payment_status'] === 'paid'
                || ($latestPayment['status'] ?? null) === 'failed'
                || empty($latestPayment['reference'])
                || str_starts_with((string) $latestPayment['reference'], 'COD-')
            ) {
                return Response::success('Payment status retrieved.', [
                    'order_reference'       => $order['order_reference'],
                    'payment_status'        => $order['payment_status'],
                    'latest_payment_status' => $latestPayment['status'] ?? null,
                    'total_amount'          => (float) $order['total_amount'],
                ]);
            }

            // Actively resolve against Safaricom, mirroring the website's
            // MpesaController::pollStatus() and the same pattern already
            // used for vendor subscriptions / auction orders — the app
            // was otherwise relying purely on the async webhook to update
            // payment_status, which is why polling could sit on "pending"
            // far longer than the website (which self-heals every 5s
            // poll even if the webhook is slow or never arrives).
            $mpesa  = new MpesaService();
            $result = $mpesa->queryStatus($latestPayment['reference']);
            $data   = $result['data'] ?? [];
            $code   = isset($data['ResultCode']) ? (int) $data['ResultCode'] : null;

            if ($code === 0) {
                $this->payment->updateStatus((int) $latestPayment['id'], 'paid');
                $this->order->updatePaymentStatus($orderId, 'paid');
                $order['payment_status'] = 'paid';
                $latestPayment['status'] = 'paid';
            } elseif (in_array($code, [1032, 2001, 1019, 1037], true)) {
                // Known Safaricom failure/cancellation codes, matching
                // the same list used elsewhere in this app.
                $this->payment->updateStatus((int) $latestPayment['id'], 'failed');
                $latestPayment['status'] = 'failed';
            }
            // Otherwise still pending — leave statuses as-is.

            return Response::success('Payment status retrieved.', [
                'order_reference'       => $order['order_reference'],
                'payment_status'        => $order['payment_status'],
                'latest_payment_status' => $latestPayment['status'] ?? null,
                'total_amount'          => (float) $order['total_amount'],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch payment status.');
        }
    }

    // ==========================================================
    // PHONE FORMAT HELPER
    // ==========================================================

    private function formatPhone(string $phone): ?string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($phone, '254') && strlen($phone) === 12) {
            return $phone;
        }

        if (str_starts_with($phone, '0') && strlen($phone) === 10) {
            return '254' . substr($phone, 1);
        }

        if (str_starts_with($phone, '7') && strlen($phone) === 9) {
            return '254' . $phone;
        }

        return null;
    }
}
