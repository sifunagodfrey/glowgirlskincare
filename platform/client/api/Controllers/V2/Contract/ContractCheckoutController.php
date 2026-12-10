<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Contract;

use PDO;
use Exception;
use Throwable;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\ContractCustomer;
use Isokoni\Api\Models\ContractProduct;
use Isokoni\Api\Models\ContractOrder;
use Isokoni\Api\Models\User;
use Core\Services\NotificationEmailService;
use Core\Services\AdminNotificationService;

/**
 * --------------------------------------------------------------------------
 * ContractCheckoutController
 * --------------------------------------------------------------------------
 *
 * Handles placing and viewing orders under contract pricing.
 *
 * Routes (all require auth):
 *   POST /api/v2/contract/{id}/checkout    → store()       place order
 *   GET  /api/v2/contract/orders           → orders()      list all orders
 *   GET  /api/v2/contract/orders/{id}      → orderDetail() single order
 *
 * Checkout Flow:
 *   1. Customer browses contract products (ContractDashboardController@products)
 *   2. Selects items + quantities
 *   3. POST /contract/{contract_id}/checkout with items array
 *   4. System validates:
 *      - Contract is active and within dates
 *      - Each product is in the contract with valid per-item dates
 *      - Stock is sufficient
 *   5. Order is created in isk_contract_orders + isk_contract_order_items
 *   6. Customer then pays via ContractPaymentController
 *
 * Related Models:
 *   ContractCustomer.php (validates contract access + orderability)
 *   ContractProduct.php  (validates and resolves items with custom prices)
 *   ContractOrder.php    (creates order in DB)
 *
 * Related Tables:
 *   isk_contract_customers, isk_contract_products,
 *   isk_contract_orders, isk_contract_order_items
 *
 */
class ContractCheckoutController
{
    private PDO $pdo;
    private ContractCustomer $contract;
    private ContractProduct $product;
    private ContractOrder $order;
    private User $user;

    public function __construct(PDO $pdo)
    {
        $this->pdo      = $pdo;
        $this->contract = new ContractCustomer($pdo);
        $this->product  = new ContractProduct($pdo);
        $this->order    = new ContractOrder($pdo);
        $this->user     = new User($pdo);
    }

    // ==========================================================
    // PLACE ORDER
    // POST /contract/{id}/checkout  [auth]
    // {id} = contract_id
    // ==========================================================

    public function store(array $request): string
    {
        try {

            $userId     = (int) ($request['auth']['id'] ?? 0);
            $contractId = (int) ($request['params']['id'] ?? 0);
            $body       = $request['body'] ?? [];

            if ($contractId <= 0) {
                return Response::badRequest('Invalid contract ID.');
            }

            // -------------------
            // Validate request body
            // -------------------

            $validation = Validator::validate($body, [
                'items' => 'required|array|min:1',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            if (empty($body['items']) || !is_array($body['items'])) {
                return Response::badRequest('Order must contain at least one item.');
            }

            // -------------------
            // Validate each item has product_id and quantity
            // -------------------

            foreach ($body['items'] as $idx => $item) {
                if (empty($item['product_id']) || empty($item['quantity'])) {
                    return Response::badRequest(
                        "Item at index {$idx} must have product_id and quantity."
                    );
                }
            }

            // -------------------
            // Verify contract is active and orderable
            // -------------------

            $reason = '';
            if (!$this->contract->isOrderable($contractId, $userId, $reason)) {
                return Response::badRequest($reason);
            }

            // -------------------
            // Validate products and resolve contract prices
            // This also checks per-product dates and stock
            // Throws Exception with message on any failure
            // -------------------

            $resolved = $this->product->validateAndResolveItems($contractId, $body['items']);

            // -------------------
            // Create order
            // -------------------

            $orderResult = $this->order->create(
                $contractId,
                $resolved['items'],
                $resolved['total_amount']
            );

            $this->notifyOrderPlaced($userId, $contractId, $orderResult, $resolved['items']);

            return Response::success(
                'Order placed successfully. Proceed to payment.',
                [
                    'contract_order_id' => $orderResult['order_id'],
                    'order_reference'   => $orderResult['order_reference'],
                    'total_amount'      => $orderResult['total_amount'],
                    'items_count'       => count($resolved['items']),
                    'items_summary'     => array_map(function (array $item): array {
                        return [
                            'product_name' => $item['product_name'],
                            'quantity'     => $item['quantity'],
                            'unit_price'   => $item['unit_price'],
                            'currency'     => $item['currency'],
                            'line_total'   => $item['line_total'],
                        ];
                    }, $resolved['items']),
                ],
                null, 201
            );

        } catch (Exception $e) {
            // Descriptive messages from validateAndResolveItems are safe to surface
            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // SIDE EFFECTS — never allowed to break the main request
    // ==========================================================

    private function notifyOrderPlaced(
        int $userId,
        int $contractId,
        array $orderResult,
        array $items
    ): void {
        $user = $this->user->findById($userId) ?? [];

        try {
            $contract = $this->contract->findByIdAndUser($contractId, $userId) ?? [];
            $emailOrder = [
                'order_reference' => $orderResult['order_reference'],
                'total_amount'    => $orderResult['total_amount'],
                'items'           => $items,
            ];
            (new NotificationEmailService())->contractOrderPlaced($emailOrder, $contract, $user);
        } catch (Throwable $e) {}

        try {
            $name = $user['first_name'] ?? 'A customer';
            AdminNotificationService::notify(
                $this->pdo,
                'Contract order placed',
                "{$name} placed order {$orderResult['order_reference']} against contract #{$contractId}.",
                '/manage/contracts/orders/' . $orderResult['order_id'],
                $userId
            );
        } catch (Throwable $e) {}
    }

    // ==========================================================
    // LIST ORDERS (across all customer's contracts)
    // GET /contract/orders  [auth]
    // ==========================================================

    public function orders(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $validation = Validator::validate($query, [
                'status'         => 'nullable|in:pending,processing,completed,cancelled',
                'payment_status' => 'nullable|in:unpaid,partially_paid,paid,refunded',
                'page'           => 'nullable|integer',
                'per_page'       => 'nullable|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Invalid query parameters.', array_keys($validation['errors']));
            }

            $result = $this->order->getByUser($userId, [
                'status'         => $query['status']         ?? null,
                'payment_status' => $query['payment_status'] ?? null,
                'page'           => $query['page']           ?? 1,
                'per_page'       => $query['per_page']       ?? 10,
            ]);

            return Response::paginated($result, 'Contract orders fetched successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch orders.');
        }
    }

    // ==========================================================
    // SINGLE ORDER DETAIL
    // GET /contract/orders/{id}  [auth]
    // {id} = contract_order_id
    // ==========================================================

    public function orderDetail(array $request): string
    {
        try {

            $userId  = (int) ($request['auth']['id'] ?? 0);
            $orderId = (int) ($request['params']['id'] ?? 0);

            if ($orderId <= 0) {
                return Response::badRequest('Invalid order ID.');
            }

            $order = $this->order->findByIdAndUser($orderId, $userId);

            if (!$order) {
                return Response::notFound('Contract order not found.');
            }

            return Response::success('Contract order fetched successfully.', $order);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch order detail.');
        }
    }
}
