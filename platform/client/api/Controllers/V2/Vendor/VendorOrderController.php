<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Vendor;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Throwable;
use Isokoni\Api\Models\VendorOrder;
use Core\Services\MailConfigService;
use Core\Services\NotificationEmailService;
use Isokoni\Api\Models\Vendor;
use Isokoni\Api\Models\UserMessage;

/**
 * --------------------------------------------------------------------------
 * VendorOrderController
 * --------------------------------------------------------------------------
 *
 * Manages vendor's incoming orders. All routes require vendor middleware.
 * Vendors can only see and update orders that contain their products.
 *
 * Routes:
 *   GET  /api/v2/vendor/orders               → index()       list orders
 *   GET  /api/v2/vendor/orders/{id}          → show()        order detail
 *   POST /api/v2/vendor/orders/{id}/status   → updateStatus() mark shipped/etc
 *
 * Status Vendors Can Set:
 *   shipping_status: pending → shipped → delivered
 *   Vendors CANNOT change payment_status or overall order status.
 *   Those are admin-managed on the website.
 *
 * ID Note:
 *   isk_order_items.vendor_id = isk_users.id (vendor's user_id from JWT)
 *   So all queries use Auth::id() directly against isk_order_items.vendor_id
 *
 * Related Models:  VendorOrder.php
 * Related Tables:  isk_orders, isk_order_items, isk_products, isk_users
 *
 */
class VendorOrderController
{
    private PDO $pdo;
    private VendorOrder $order;
    private Vendor $vendor;
    private UserMessage $messages;

    public function __construct(PDO $pdo)
    {
        $this->pdo      = $pdo;
        $this->order    = new VendorOrder($pdo);
        $this->vendor   = new Vendor($pdo);
        $this->messages = new UserMessage($pdo);
    }

    // ==========================================================
    // ORDER LIST
    // GET /vendor/orders  [vendor]
    // ==========================================================

    public function index(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $validation = Validator::validate($query, [
                'status'         => 'nullable|in:pending,processing,in_transit,delivered,completed,cancelled,refunded',
                'payment_status' => 'nullable|in:pending,paid,processing,failed,refunded',
                'page'           => 'nullable|integer',
                'per_page'       => 'nullable|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Invalid query parameters.', array_keys($validation['errors']));
            }

            $result = $this->order->getList($userId, [
                'status'         => $query['status']         ?? null,
                'payment_status' => $query['payment_status'] ?? null,
                'page'           => $query['page']           ?? 1,
                'per_page'       => $query['per_page']       ?? 10,
            ]);

            return Response::paginated($result, 'Orders fetched successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch orders.');
        }
    }

    // ==========================================================
    // SINGLE ORDER DETAIL
    // GET /vendor/orders/{id}  [vendor]
    // ==========================================================

    public function show(array $request): string
    {
        try {

            $userId  = (int) ($request['auth']['id'] ?? 0);
            $orderId = (int) ($request['params']['id'] ?? 0);

            if ($orderId <= 0) {
                return Response::badRequest('Invalid order ID.');
            }

            $order = $this->order->findByIdAndVendor($orderId, $userId);

            if (!$order) {
                return Response::notFound('Order not found.');
            }

            return Response::success('Order fetched successfully.', $order);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch order.');
        }
    }

    // ==========================================================
    // UPDATE SHIPPING STATUS
    // POST /vendor/orders/{id}/status  [vendor]
    // ==========================================================

    /**
     * Vendors can only update shipping_status.
     * Valid transitions:
     *   pending → shipped → delivered
     *
     * Payment status and main order status are admin-managed only.
     */
    public function updateStatus(array $request): string
    {
        try {

            $userId  = (int) ($request['auth']['id'] ?? 0);
            $orderId = (int) ($request['params']['id'] ?? 0);
            $body    = $request['body'] ?? [];

            if ($orderId <= 0) {
                return Response::badRequest('Invalid order ID.');
            }

            $validation = Validator::validate($body, [
                'shipping_status' => 'required|in:pending,shipped,in_transit,delivered,cancelled',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            // -------------------
            // Verify order belongs to this vendor
            // -------------------

            $order = $this->order->findByIdAndVendor($orderId, $userId);

            if (!$order) {
                return Response::notFound('Order not found.');
            }

            // -------------------
            // Update shipping_status
            // -------------------

            $this->pdo->prepare("
                UPDATE isk_orders
                SET shipping_status = ?,
                    updated_at = NOW()
                WHERE id = ?
            ")->execute([$body['shipping_status'], $orderId]);

            try {
                $customer = [
                    'first_name' => $order['customer_first_name'] ?? null,
                    'email'      => $order['customer_email'] ?? null,
                ];
                MailConfigService::load($this->pdo);
                (new NotificationEmailService())->orderStatusChanged(
                    $order,
                    $customer,
                    $body['shipping_status']
                );
            } catch (Throwable $e) {}

            try {
                $label = ucwords(str_replace('_', ' ', $body['shipping_status']));
                $this->messages->create(
                    (int) $order['user_id'],
                    'Order Update: ' . $order['order_code'],
                    "Your order {$order['order_code']} shipping status is now: {$label}.",
                    'order',
                    $orderId
                );
            } catch (Throwable $e) {}

            return Response::success(
                'Shipping status updated to: ' . $body['shipping_status'],
                ['shipping_status' => $body['shipping_status']]
            );

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }
}
