<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V3\Orders;

use PDO;
use Throwable;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Order;
use Isokoni\Api\Models\OrderItem;
use Isokoni\Api\Models\OrderReturn;
use Isokoni\Api\Models\User;
use Isokoni\Api\Models\UserMessage;
use Core\Services\NotificationEmailService;
use Core\Services\AdminNotificationService;

/**
 * --------------------------------------------------------------------------
 * OrderActionController (v3)
 * --------------------------------------------------------------------------
 *
 * Customer-initiated order lifecycle actions. Mirrors the web client
 * portal's already-working Client\OrderController::cancel() and
 * Client\ReturnController::store().
 *
 * Routes:
 *   POST /api/v3/orders/{id}/cancel  [auth]  → cancel()
 *   POST /api/v3/orders/returns      [auth]  → requestReturn()
 *
 */
class OrderActionController
{
    private PDO         $pdo;
    private Order       $order;
    private OrderItem   $orderItems;
    private OrderReturn $orderReturn;
    private User        $user;
    private UserMessage $messages;

    public function __construct(PDO $pdo)
    {
        $this->pdo         = $pdo;
        $this->order       = new Order($pdo);
        $this->orderItems  = new OrderItem($pdo);
        $this->orderReturn = new OrderReturn($pdo);
        $this->user        = new User($pdo);
        $this->messages    = new UserMessage($pdo);
    }

    // ==========================================================
    // CANCEL
    // POST /orders/{id}/cancel  [auth]
    // ==========================================================

    public function cancel(array $request): string
    {
        try {

            $userId  = (int) ($request['auth']['id'] ?? 0);
            $orderId = (int) ($request['params']['id'] ?? 0);

            if ($orderId <= 0) {
                return Response::badRequest('Invalid order ID.');
            }

            $reason  = '';
            $updated = $this->order->cancel($userId, $orderId, $reason);

            if (!$updated) {
                return Response::badRequest($reason ?: 'Unable to cancel this order.');
            }

            // The JWT payload only carries {id, email, role_id} — never
            // first_name — so a real lookup is needed for personalization.
            $user = $this->user->findById($userId) ?? [];

            try {
                (new NotificationEmailService())->orderStatusChanged(
                    $updated,
                    $user,
                    'cancelled'
                );
            } catch (Throwable $e) {}

            try {
                $this->messages->create(
                    $userId,
                    'Order Cancelled: ' . $updated['order_code'],
                    "Your order {$updated['order_code']} has been cancelled.",
                    'order',
                    $orderId
                );
            } catch (Throwable $e) {}

            try {
                $name = $user['first_name'] ?? 'A customer';
                AdminNotificationService::notify(
                    $this->pdo,
                    'Order cancelled by customer',
                    "{$name} has cancelled order #{$updated['order_code']}.",
                    '/manage/ecommerce/orders/' . $orderId,
                    $userId
                );
            } catch (Throwable $e) {}

            return Response::success('Your order has been cancelled successfully.', $updated);

        } catch (Exception $e) {
            return Response::serverError('Failed to cancel order.');
        }
    }

    // ==========================================================
    // REQUEST RETURN
    // POST /orders/returns  [auth]
    // Body: { "order_id": 123, "reason": "..." }
    // ==========================================================

    public function requestReturn(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'order_id' => 'required|integer',
                'reason'   => 'required|min:1|max:1000',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $orderId = (int) $body['order_id'];
            $reason  = trim((string) $body['reason']);

            $order = $this->order->findForStatus($userId, $orderId);

            if (!$order) {
                return Response::notFound('Order not found.');
            }

            if (!in_array($order['status'], ['completed', 'delivered'], true)) {
                return Response::badRequest('This order cannot be returned.');
            }

            if ($this->orderReturn->existsForOrder($orderId)) {
                return Response::badRequest('A return request for this order already exists.');
            }

            $items = $this->orderItems->getByOrder($orderId);

            if (empty($items)) {
                return Response::badRequest('This order has no items to return.');
            }

            $this->orderReturn->createForOrder($orderId, $userId, $reason, $items);

            $user = $this->user->findById($userId) ?? [];

            try {
                (new NotificationEmailService())->returnRequested($order, $user);
            } catch (Throwable $e) {}

            try {
                $this->messages->create(
                    $userId,
                    'Return Requested: ' . $order['order_code'],
                    "Your return request for order {$order['order_code']} has been submitted and is pending review.",
                    'order',
                    $orderId
                );
            } catch (Throwable $e) {}

            try {
                $name = $user['first_name'] ?? 'A customer';
                AdminNotificationService::notify(
                    $this->pdo,
                    'New client return request',
                    "{$name} requested a return for order #{$order['order_code']}.",
                    '/manage/ecommerce/returns',
                    $userId
                );
            } catch (Throwable $e) {}

            return Response::success(
                'Return request submitted successfully for all items. Our team will review it shortly.',
                [
                    'order_id' => $orderId,
                    'status'   => 'requested',
                ]
            );

        } catch (Exception $e) {
            return Response::serverError('Failed to submit return request.');
        }
    }
}
