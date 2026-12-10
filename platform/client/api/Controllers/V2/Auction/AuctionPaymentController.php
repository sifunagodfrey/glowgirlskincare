<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Auction;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Models\AuctionOrder;
use Isokoni\Api\Models\AuctionWinner;
use Isokoni\Api\Core\Services\MpesaService;

/**
 * --------------------------------------------------------------------------
 * AuctionPaymentController
 * --------------------------------------------------------------------------
 *
 * Handles payment initiation for won auction orders.
 *
 * Routes (all require auth middleware):
 *   POST /api/v2/auction/{id}/pay/mpesa            → mpesa()
 *   POST /api/v2/auction/{id}/pay/cash-on-delivery → cashOnDelivery()
 *
 * {id} in the routes = auction_order id (from isk_auction_orders)
 *
 * M-Pesa Flow:
 *   1. Client POSTs order_id + phone number
 *   2. Controller initiates STK push via MpesaService
 *   3. Returns checkout_request_id to client for polling
 *   4. M-Pesa callback fires to webhook → updates payment_status to 'paid'
 *
 * NOTE — Webhook does not cover auction orders:
 *   The M-Pesa webhook (Webhooks/PaymentWebhookController.php) only
 *   handles isk_orders, not isk_auction_orders. status() below
 *   compensates by actively re-querying Safaricom on every poll
 *   (MpesaService::queryStatus()), so payment still resolves correctly
 *   without relying on the webhook ever firing for this table.
 *
 * Related Models:  AuctionOrder.php, AuctionWinner.php
 * Related Services: core/Services/MpesaService.php
 * Related Tables:   isk_auction_orders, isk_auction_winners, isk_pending_mpesa
 *
 */
class AuctionPaymentController
{
    private PDO $pdo;
    private AuctionOrder $order;
    private AuctionWinner $winner;

    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->order  = new AuctionOrder($pdo);
        $this->winner = new AuctionWinner($pdo);
    }

    // ==========================================================
    // M-PESA PAYMENT
    // POST /auction/{id}/pay/mpesa  [auth]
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
            // Validate input
            // -------------------

            $validation = Validator::validate($body, [
                'phone' => 'required|min:9',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Phone number is required.', array_keys($validation['errors']));
            }

            // -------------------
            // Fetch and verify order belongs to user
            // -------------------

            $order = $this->order->findByIdAndUser($orderId, $userId);

            if (!$order) {
                return Response::notFound('Auction order not found.');
            }

            if ($order['payment_status'] === 'paid') {
                return Response::badRequest('This order has already been paid.');
            }

            // -------------------
            // Format phone for M-Pesa (254XXXXXXXXX)
            // -------------------

            $phone = $this->formatPhone($body['phone']);

            if (!$phone) {
                return Response::badRequest('Invalid phone number. Use format: 07XXXXXXXX or 254XXXXXXXXX');
            }

            // -------------------
            // Initiate M-Pesa STK Push
            // -------------------

            $mpesa = new MpesaService();

            $result = $mpesa->stkPush(
                phone:       $phone,
                amount:      $order['total_amount'],
                reference:   $order['order_code'],
                description: 'Isokoni Auction Payment'
            );

            if (!($result['success'] ?? false)) {
                return Response::badRequest(
                    'M-Pesa payment initiation failed. Please try again.',
                    ['mpesa_error' => $result['error'] ?? 'Unknown error']
                );
            }

            // -------------------
            // Store checkout_request_id for webhook matching
            // NOTE: Requires ALTER TABLE (see file header)
            // -------------------

            $checkoutRequestId = $result['data']['CheckoutRequestID'] ?? null;

            if ($checkoutRequestId) {
                try {
                    $this->order->storeMpesaReference($orderId, $checkoutRequestId);
                } catch (\Throwable $e) {
                    // Column may not exist yet — log and continue
                    // The payment still proceeds; webhook matching will need the column
                    error_log('AuctionPayment: Could not store mpesa_checkout_request_id — ' . $e->getMessage());
                }

                // Also store in isk_pending_mpesa for webhook compatibility
                $this->pdo->prepare("
                    INSERT INTO isk_pending_mpesa
                        (checkout_request_id, phone, amount, user_id, order_id)
                    VALUES (?, ?, ?, ?, ?)
                ")->execute([
                    $checkoutRequestId,
                    $phone,
                    $order['total_amount'],
                    $userId,
                    $orderId, // stores auction_order_id here — webhook must handle this
                ]);
            }

            return Response::success('M-Pesa STK push sent. Please check your phone to complete payment.', [
                'checkout_request_id' => $checkoutRequestId,
                'order_code'          => $order['order_code'],
                'amount'              => $order['total_amount'],
                'phone'               => $phone,
            ]);

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // CASH ON DELIVERY
    // POST /auction/{id}/pay/cash-on-delivery  [auth]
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

            $order = $this->order->findByIdAndUser($orderId, $userId);

            if (!$order) {
                return Response::notFound('Auction order not found.');
            }

            if ($order['payment_status'] === 'paid') {
                return Response::badRequest('This order has already been paid.');
            }

            if ($order['payment_method'] !== 'cash_on_delivery') {
                return Response::badRequest('This order is not set for Cash on Delivery.');
            }

            // -------------------
            // COD: keep payment_status = 'pending'
            // Fulfillment team confirms payment on delivery
            // No external API call needed
            // -------------------

            return Response::success(
                'Cash on Delivery confirmed. Your order is being processed.',
                [
                    'order_code'     => $order['order_code'],
                    'amount'         => $order['total_amount'],
                    'payment_status' => 'pending',
                    'payment_method' => 'cash_on_delivery',
                ]
            );

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // PAYMENT STATUS CHECK
    // GET /auction/orders/{id}/payment-status  [auth]
    // ==========================================================

    public function status(array $request): string
    {
        try {

            $userId  = (int) ($request['auth']['id'] ?? 0);
            $orderId = (int) ($request['params']['id'] ?? 0);

            if ($orderId <= 0) {
                return Response::badRequest('Invalid order ID.');
            }

            $order = $this->order->findByIdAndUser($orderId, $userId);

            if (!$order) {
                return Response::notFound('Auction order not found.');
            }

            // Already resolved — no need to re-query M-Pesa.
            if ($order['payment_status'] !== 'pending'
                || $order['payment_method'] !== 'mpesa'
                || empty($order['mpesa_checkout_request_id'])
            ) {
                return Response::success('Payment status retrieved.', [
                    'order_code'     => $order['order_code'],
                    'payment_status' => $order['payment_status'],
                    'payment_method' => $order['payment_method'],
                    'total_amount'   => $order['total_amount'],
                ]);
            }

            // Actively resolve, mirroring the website's M-Pesa polling and
            // this same pattern already used for vendor subscriptions —
            // the webhook only handles isk_orders, not isk_auction_orders,
            // so this is the only thing that ever transitions an auction
            // order's payment_status away from 'pending'.
            $mpesa  = new MpesaService();
            $result = $mpesa->queryStatus($order['mpesa_checkout_request_id']);
            $data   = $result['data'] ?? [];
            $code   = isset($data['ResultCode']) ? (int) $data['ResultCode'] : null;

            if ($code === 0) {
                $this->order->updatePaymentStatus($orderId, 'paid');
                $this->winner->markPaid((int) $order['auction_id'], $orderId);
                $order['payment_status'] = 'paid';
            } elseif (in_array($code, [1032, 2001, 1019, 1037], true)) {
                // Known Safaricom failure/cancellation codes, matching
                // the same list used for vendor subscription payments.
                $this->order->updatePaymentStatus($orderId, 'failed');
                $order['payment_status'] = 'failed';
            }
            // Otherwise still pending — leave payment_status as-is.

            return Response::success('Payment status retrieved.', [
                'order_code'     => $order['order_code'],
                'payment_status' => $order['payment_status'],
                'payment_method' => $order['payment_method'],
                'total_amount'   => $order['total_amount'],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch payment status.');
        }
    }

    // ==========================================================
    // PHONE FORMAT HELPER
    // ==========================================================

    /**
     * Normalize phone to 254XXXXXXXXX format for M-Pesa.
     * Accepts: 07XXXXXXXX, 7XXXXXXXX, 2547XXXXXXXX, +2547XXXXXXXX
     */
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
