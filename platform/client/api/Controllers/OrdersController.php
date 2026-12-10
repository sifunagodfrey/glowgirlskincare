<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Throwable;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Core\Auth;
use Isokoni\Api\Models\Order;
use Isokoni\Api\Models\OrderTracking;
use Isokoni\Api\Models\Checkout;
use Isokoni\Api\Models\User;
use Isokoni\Api\Models\UserMessage;
use Isokoni\Api\Models\LoyaltyPoints;
use Core\Services\NotificationEmailService;

/**
 * --------------------------------------------------------------------------
 * OrdersController
 * --------------------------------------------------------------------------
 *
 * Handles authenticated customer order management.
 *
 */

class OrdersController
{
    private Order $orders;
    private OrderTracking $tracking;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->orders   = new Order($pdo);
        $this->tracking = new OrderTracking($pdo);
    }

    // ==========================================================
    // CREATE ORDER
    // POST /orders
    // ==========================================================

   public function store(array $request): void
    {
        $userId = Auth::id($request);

        if (!$userId) {
            echo Response::unauthorized();
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        $validation = Validator::validate($data, [
            'shipping_county_id'   => 'required|integer|min:1',
            'shipping_location_id' => 'required|integer|min:1',
            'items'                => 'required|array|min:1',
        ]);

        if (!$validation['valid']) {
            echo Response::validationError(
                'Invalid order payload.',
                array_keys($validation['errors'])
            );
            return;
        }

        try {

            // -------------------
            // Recalculate checkout
            // -------------------

            $pdo = $this->orders->getPdo();
            $checkout = new Checkout($pdo);

            $preview = $checkout->preview(
                $data['items'],
                (int)$data['shipping_county_id'],
                (int)$data['shipping_location_id']
            );

            $summary = $preview['summary'];

            $checkoutData = [
                'total'                => $summary['grand_total'],
                'shipping'             => $summary['shipping_fee'],
                'tax'                  => 0,
                'currency'             => 'KES',
                'shipping_county_id'   => (int)$data['shipping_county_id'],
                'shipping_location_id' => (int)$data['shipping_location_id'],
                'items'                => $data['items']
            ];

            $phone = $data['phone'] ?? null;

            // -------------------
            // Loyalty points redemption (optional)
            // -------------------

            $loyaltyRedemption = [];
            $pointsToRedeem = (int) ($data['loyalty_points_to_redeem'] ?? 0);

            if ($pointsToRedeem > 0) {
                try {
                    $loyaltyPreview = (new LoyaltyPoints($pdo))->previewRedemption(
                        $userId,
                        (float) $checkoutData['total'],
                        $pointsToRedeem
                    );

                    if ($loyaltyPreview['points_applied'] > 0 && $loyaltyPreview['discount_amount'] > 0) {
                        $checkoutData['total'] = $loyaltyPreview['order_total_after'];
                        $loyaltyRedemption = [
                            'user_id'         => $userId,
                            'points_applied'  => $loyaltyPreview['points_applied'],
                            'discount_amount' => $loyaltyPreview['discount_amount'],
                        ];
                    }
                } catch (\Throwable $e) {
                    // Invalid redemption request (stale balance, below
                    // minimum, etc.) — proceed without redemption rather
                    // than failing the whole checkout.
                }
            }

            $order = $this->orders->create(
                $userId,
                $checkoutData,
                $phone,
                $loyaltyRedemption
            );

            $this->recordCheckoutOptions(
                (int) $order['order_id'],
                $data['items'],
                $preview['items'],
                (float) $summary['expedite_total']
            );

            $this->notifyOrderPlaced($userId, (int) $order['order_id'], $loyaltyRedemption);

            echo Response::success(
                'Order created successfully.',
                $order
            );

        } catch (\Throwable $e) {
            echo Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // RECORD GIFT WRAP / EXPEDITE SELECTIONS AGAINST THE ORDER
    //
    // $rawItems  — the client's original per-item payload (has the
    //              'gift_wrap' bool / 'expedite_time' string selections).
    // $previewItems — Checkout::preview()'s processed items, same order/
    //              length as $rawItems (has the computed 'gift_fee' /
    //              'expedite_fee' per item). Zipped by index to combine
    //              selection + fee into what Order::recordGiftWrapping()/
    //              recordExpedite() expect.
    // ==========================================================

    private function recordCheckoutOptions(
        int $orderId,
        array $rawItems,
        array $previewItems,
        float $expediteTotal
    ): void {
        try {
            $merged = [];

            foreach ($rawItems as $i => $raw) {
                $preview = $previewItems[$i] ?? [];

                $merged[] = [
                    'product_id'    => $raw['product_id'] ?? ($preview['product_id'] ?? 0),
                    'variant_id'    => $raw['variant_id'] ?? null,
                    'quantity'      => $raw['quantity'] ?? ($preview['quantity'] ?? 1),
                    'gift_wrap'     => !empty($raw['gift_wrap']),
                    'gift_fee'      => $preview['gift_fee'] ?? 0,
                    'expedite_time' => $raw['expedite_time'] ?? null,
                ];
            }

            $this->orders->recordGiftWrapping($orderId, $merged);
            $this->orders->recordExpedite($orderId, $merged, $expediteTotal);
        } catch (\Throwable $e) {
            // Never let a recording failure break order creation itself.
        }
    }

    // ==========================================================
    // NOTIFY — ORDER PLACED (email + inbox). Silent on failure, never
    // breaks order creation.
    // ==========================================================

    private function notifyOrderPlaced(int $userId, int $orderId, array $loyaltyRedemption = []): void
    {
        try {
            $found = $this->orders->findWithItems($userId, $orderId);

            if (!$found) {
                return;
            }

            $order = $found['order'];
            $order['items'] = array_map(
                fn(array $item) => [
                    'name'     => $item['product_name'] ?? '',
                    'quantity' => $item['quantity'] ?? 1,
                    'price'    => $item['price'] ?? 0,
                ],
                $found['items']
            );

            $user = (new User($this->orders->getPdo()))->findById($userId) ?? [];

            try {
                (new NotificationEmailService())->orderPlaced($order, $user);
            } catch (Throwable $e) {}

            try {
                (new UserMessage($this->orders->getPdo()))->create(
                    $userId,
                    'Order Placed: ' . $order['order_code'],
                    "Your order {$order['order_code']} has been placed and is now pending payment confirmation.",
                    'order',
                    $orderId
                );
            } catch (Throwable $e) {}

            $this->notifyVendorsOfNewOrder($order, $found['items']);

            if (($loyaltyRedemption['points_applied'] ?? 0) > 0) {
                $pointsApplied  = (int) $loyaltyRedemption['points_applied'];
                $discountAmount = (float) $loyaltyRedemption['discount_amount'];

                try {
                    (new NotificationEmailService())->loyaltyPointsRedeemed(
                        $user,
                        $pointsApplied,
                        $discountAmount,
                        $order['order_code']
                    );
                } catch (Throwable $e) {}

                try {
                    (new UserMessage($this->orders->getPdo()))->create(
                        $userId,
                        'Loyalty Points Redeemed',
                        "You redeemed {$pointsApplied} loyalty points for a KES {$discountAmount} discount on order #{$orderId}.",
                        'order',
                        $orderId
                    );
                } catch (Throwable $e) {}
            }

        } catch (Throwable $e) {}
    }

    // ==========================================================
    // NOTIFY — VENDOR(S) OF A NEW ORDER (email only, matching the
    // website's OrderEmailService::sendNewOrderToVendors() — the
    // website doesn't create an inbox message for this event either).
    // Previously never called at all: vendors got no notification of
    // any kind when a customer placed an order via the app.
    // ==========================================================

    private function notifyVendorsOfNewOrder(array $order, array $rawItems): void
    {
        try {
            $pdo = $this->orders->getPdo();
            $userModel = new User($pdo);

            $byVendor = [];
            foreach ($rawItems as $item) {
                $vendorId = (int) ($item['vendor_id'] ?? 0);
                if ($vendorId <= 0) continue;
                $byVendor[$vendorId]['items'][] = [
                    'name'     => $item['product_name'] ?? '',
                    'quantity' => $item['quantity'] ?? 1,
                ];
                $byVendor[$vendorId]['total'] =
                    ($byVendor[$vendorId]['total'] ?? 0)
                    + ((float) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 1));
            }

            foreach ($byVendor as $vendorId => $data) {
                try {
                    $vendorUser = $userModel->findById($vendorId);
                    if (!$vendorUser || empty($vendorUser['email'])) continue;

                    (new NotificationEmailService())->vendorOrderReceived(
                        $vendorUser,
                        [
                            'order_code'   => $order['order_code'] ?? '#',
                            'items'        => $data['items'],
                            'vendor_total' => $data['total'],
                        ]
                    );
                } catch (Throwable $e) {}
            }
        } catch (Throwable $e) {}
    }

    // ==========================================================
    // LIST ORDERS
    // GET /orders
    // ==========================================================

    public function index(array $request): void
    {
        $userId = Auth::id($request);

        if (!$userId) {
            echo Response::unauthorized();
            return;
        }

        $query = $_GET ?? [];

        $validation = Validator::validate($query, [
            'page'     => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
            'status'   => 'nullable|in:pending,processing,in_transit,delivered,completed,cancelled,refunded',
        ]);

        if (!$validation['valid']) {
            echo Response::validationError(
                'Invalid query parameters.',
                array_keys($validation['errors'])
            );
            return;
        }

        try {

            $page    = (int)($query['page'] ?? 1);
            $perPage = (int)($query['per_page'] ?? 10);
            $status  = $query['status'] ?? null;

            $result = $this->orders->list(
                $userId,
                $page,
                $perPage,
                $status
            );

            echo Response::paginated(
                $result,
                'Orders fetched successfully.'
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to fetch orders.');
        }
    }

    // ==========================================================
    // SHOW ORDER
    // GET /orders/{id}
    // ==========================================================

    public function show(array $request, array $params): void
    {
        $userId = Auth::id($request);

        if (!$userId) {
            echo Response::unauthorized();
            return;
        }

        $orderId = (int)($params['id'] ?? 0);

        if ($orderId <= 0) {
            echo Response::badRequest('Invalid order ID.');
            return;
        }

        try {

            $order = $this->orders->findWithItems(
                $userId,
                $orderId
            );

            if (!$order) {
                echo Response::notFound('Order not found.');
                return;
            }

            echo Response::success(
                'Order fetched successfully.',
                $order
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to fetch order.');
        }
    }

    // ==========================================================
    // TRACK ORDER
    // GET /orders/{id}/tracking
    // ==========================================================

    public function tracking(array $request, array $params): string
    {
        $userId = Auth::id($request);

        if (!$userId) {
            return Response::unauthorized();
        }

        $orderId = (int)($params['id'] ?? 0);

        if ($orderId <= 0) {
            return Response::badRequest('Invalid order ID.');
        }

        try {

            $tracking = $this->tracking->getTimelineForUser(
                $userId,
                $orderId
            );

            if (!$tracking) {
                return Response::notFound('Order not found.');
            }

            return Response::success(
                'Tracking timeline fetched successfully.',
                $tracking['timeline'] ?? []
            );

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch tracking information.');
        }
    }

    // ==========================================================
    // RETRY PAYMENT
    // POST /orders/{id}/pay
    // ==========================================================

    public function retryPayment(array $request, array $params): void
    {
        $userId = Auth::id($request);

        if (!$userId) {
            echo Response::unauthorized();
            return;
        }

        $orderId = (int)($params['id'] ?? 0);

        if ($orderId <= 0) {
            echo Response::badRequest('Invalid order ID.');
            return;
        }

        try {

            $result = $this->orders->retryPayment(
                $userId,
                $orderId
            );

            echo Response::success(
                'Payment retry response generated.',
                $result
            );

        } catch (Exception $e) {
            echo Response::serverError('Failed to retry payment.');
        }
    }
}