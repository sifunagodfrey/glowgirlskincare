<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V3\Payments;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Order;
use Isokoni\Api\Models\Wallet;
use Core\Services\OrderService;

/**
 * --------------------------------------------------------------------------
 * WalletPaymentController (v3)
 * --------------------------------------------------------------------------
 *
 * Pays for an already-created order using the customer's wallet balance.
 * Sibling of PaymentController::mpesa()/paypal()/pesapal() — but synchronous,
 * since debiting a wallet needs no external gateway round-trip.
 *
 * Route:
 *   POST /api/v3/payments/wallet  [auth]  → pay()
 *   Body: { "order_id": 123 }
 *
 * Reuses existing, already-tested model methods — no new DB logic here:
 *   Order::findForStatus()      — ownership-scoped order lookup
 *   Wallet::debit()             — atomic, balance-checked wallet debit
 *   OrderService::markAsPaid()  — same choke point every gateway webhook
 *                                 uses: idempotent payment-status flip,
 *                                 stock deduction, customer email + inbox
 *                                 notification, and loyalty points earned.
 *
 */
class WalletPaymentController
{
    private PDO          $pdo;
    private Order        $order;
    private Wallet       $wallet;
    private OrderService $orderService;

    public function __construct(PDO $pdo)
    {
        $this->pdo          = $pdo;
        $this->order        = new Order($pdo);
        $this->wallet       = new Wallet($pdo);
        $this->orderService = new OrderService($pdo);
    }

    public function pay(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'order_id' => 'required|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $orderId = (int) $body['order_id'];

            $order = $this->order->findForStatus($userId, $orderId);

            if (!$order) {
                return Response::notFound('Order not found.');
            }

            // Idempotent — matches Order::retryPayment()'s existing convention.
            if (strtolower($order['payment_status']) === 'paid') {
                return Response::success('Order already paid.', [
                    'order_id' => $orderId,
                    'status'   => 'paid',
                ]);
            }

            $amount = (float) $order['total'];

            try {
                $debited = $this->wallet->debit(
                    $userId,
                    $amount,
                    'Payment for order ' . ($order['order_code'] ?? $orderId),
                    $orderId
                );
            } catch (Exception $e) {
                // e.g. "Your wallet is currently frozen..."
                return Response::badRequest($e->getMessage());
            }

            if (!$debited) {
                return Response::badRequest('Insufficient wallet balance.');
            }

            // Handles idempotent payment-status flip, stock deduction,
            // customer email + inbox notification, and loyalty points —
            // same choke point every other gateway webhook uses.
            $this->orderService->markAsPaid($orderId);

            $balance = $this->wallet->getByUserId($userId);

            return Response::success('Payment successful.', [
                'order_id'       => $orderId,
                'status'         => 'paid',
                'amount_paid'    => $amount,
                'wallet_balance' => $balance['balance'],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to process wallet payment.');
        }
    }
}
