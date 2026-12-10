<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Checkout;
use Isokoni\Api\Models\Order;
use Isokoni\Api\Models\Payment;
use Isokoni\Api\Core\Payments\PaymentGatewayFactory;
use Isokoni\Api\Core\Services\CoopBankService;
use Isokoni\Api\Core\Services\MpesaService;
use Core\Services\OrderService;

/**
 * --------------------------------------------------------------------------
 * PaymentController
 * --------------------------------------------------------------------------
 *
 * Rules:
 * - No business logic
 * - Only orchestration
 * - Models contain all logic
 *
 */
class PaymentController
{
    private PDO $pdo;
    private Checkout $checkout;
    private Order $order;
    private Payment $payment;
    private OrderService $orderService;

    // -------------------
    // Constructor
    // -------------------

    public function __construct(PDO $pdo)
    {
        $this->pdo      = $pdo;
        $this->checkout = new Checkout($pdo);
        $this->order    = new Order($pdo);
        $this->payment  = new Payment($pdo);
        $this->orderService = new OrderService($pdo);
    }

    // ==========================================================
    // MPESA
    // ==========================================================

    public function mpesa(array $request): string
    {
        return $this->handleGateway($request, 'mpesa');
    }

    // ==========================================================
    // PAYPAL
    // ==========================================================

    public function paypal(array $request): string
    {
        return $this->handleGateway($request, 'paypal');
    }

    // ==========================================================
    // PESAPAL
    // ==========================================================

    public function pesapal(array $request): string
    {
        return $this->handleGateway($request, 'pesapal');
    }

    // ==========================================================
    // SHARED GATEWAY HANDLER
    // ==========================================================

    private function handleGateway(array $request, string $gatewaySlug): string
    {
        try {

            if (empty($request['auth']['id'])) {
                return Response::unauthorized('Authentication required.');
            }

            $userId = (int) $request['auth']['id'];
            $input = json_decode(file_get_contents('php://input'), true);

            if (!$input) {
                return Response::badRequest('Invalid JSON payload.');
            }

            Validator::required($input['order_id'] ?? null, 'Order ID is required.');
            Validator::required($input['phone'] ?? null, 'Phone number is required.');

            $orderId = (int) $input['order_id'];
            $phone   = $input['phone'];

            $order = $this->order->findForStatus($userId, $orderId);
            if (!$order) {
                return Response::notFound('Order not found.');
            }

            $amount    = (float) $order['total'];
            $currency  = $order['currency'];
            $orderCode = $order['order_code'];

            $config = $this->payment->getMethodConfig($gatewaySlug);
            $gateway = PaymentGatewayFactory::make($this->pdo, $gatewaySlug, $config);

            $gatewayResponse = $gateway->charge([
                'order_id' => $orderId,
                'amount'   => $amount,
                'currency' => $currency,
                'phone'    => $phone,
                'user_id'  => $userId
            ]);

            if (!empty($gatewayResponse['ref'])) {
                $this->order->storeGatewayReference($orderId, $gatewayResponse['ref'], $gatewaySlug);
            }

            return Response::success(
                ucfirst($gatewaySlug) . ' payment initiated.',
                [
                    'order_id'   => $orderId,
                    'order_code' => $orderCode,
                    'gateway'    => $gatewaySlug,
                    'gateway_response' => $gatewayResponse
                ]
            );

        } catch (Exception $e) {
            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // COOP BANK — STK Push (Send Money) or Bank Transfer
    // POST /payments/coopbank
    //
    // Extra body param:
    //   sub  string  'send_money' | 'bank_transfer'
    // ==========================================================

    public function coopbank(array $request): string
    {
        try {

            if (empty($request['auth']['id'])) {
                return Response::unauthorized('Authentication required.');
            }

            $userId = (int) $request['auth']['id'];
            $body   = $request['body'] ?? [];
            if (empty($body)) {
                $body = json_decode(file_get_contents('php://input'), true) ?? [];
            }

            $orderId = (int) ($body['order_id'] ?? 0);
            $sub     = $body['sub']   ?? 'send_money';
            $phone   = $body['phone'] ?? '';

            if ($orderId <= 0) {
                return Response::badRequest('Order ID is required.');
            }

            $order = $this->order->findForStatus($userId, $orderId);
            if (!$order) {
                return Response::notFound('Order not found.');
            }

            $amount    = (float) $order['total'];
            $orderCode = $order['order_code'] ?? 'ORD-' . $orderId;

            // ── Bank Transfer ──────────────────────────────────────────────
            if ($sub === 'bank_transfer') {
                $this->pdo->prepare("
                    UPDATE isk_orders
                    SET payment_status = 'pending_bank_transfer', updated_at = NOW()
                    WHERE id = ?
                ")->execute([$orderId]);

                return Response::success('Bank transfer details.', [
                    'order_id'     => $orderId,
                    'order_code'   => $orderCode,
                    'sub'          => 'bank_transfer',
                    'ref'          => null,
                    'bank_details' => [
                        'bank'           => 'Co-operative Bank of Kenya',
                        'account_name'   => 'ISOKONI LIMITED',
                        'account_number' => '01102751338001',
                        'bank_code'      => '011',
                        'reference'      => $orderCode,
                    ],
                ]);
            }

            // ── Send Money (STK Push) ──────────────────────────────────────
            if (empty(trim($phone))) {
                return Response::badRequest('Phone number is required.');
            }

            $phone = preg_replace('/\D/', '', $phone);
            if (str_starts_with($phone, '0')) {
                $phone = '254' . substr($phone, 1);
            }

            $msgRef   = 'ORD-' . $orderId . '-' . time();
            $coopbank = new CoopBankService();
            $result   = $coopbank->stkPush(
                phone:     $phone,
                amount:    $amount,
                reference: $msgRef,
                narration: 'Isokoni Order ' . $orderCode
            );

            if (!($result['success'] ?? false)) {
                return Response::badRequest(
                    $result['error'] ?? 'CoopBank STK push failed. Please try again.'
                );
            }

            // Store pending record for polling
            try {
                $this->pdo->prepare("
                    INSERT INTO isk_pending_coopbank
                        (order_id, message_reference, phone, amount, status, created_at)
                    VALUES (?, ?, ?, ?, 'pending', NOW())
                    ON DUPLICATE KEY UPDATE status = 'pending', created_at = NOW()
                ")->execute([$orderId, $msgRef, $phone, $amount]);
            } catch (\Throwable $e) { /* table may not exist yet */ }

            $this->pdo->prepare(
                "UPDATE isk_orders SET coopbank_message_reference = ? WHERE id = ?"
            )->execute([$msgRef, $orderId]);

            return Response::success('STK push sent. Check your MCoop Cash app.', [
                'order_id'     => $orderId,
                'order_code'   => $orderCode,
                'sub'          => 'send_money',
                'ref'          => $msgRef,
                'bank_details' => null,
            ]);

        } catch (Exception $e) {
            return Response::serverError('CoopBank error: ' . $e->getMessage());
        }
    }

    // ==========================================================
    // COOP BANK — Poll STK Status
    // GET /payments/coopbank/status?ref={messageReference}&order_id={id}
    //
    // Returns: { status: 'pending' | 'successful' | 'failed' }
    // ==========================================================

    public function coopbankStatus(array $request): string
    {
        try {
            $params = $request['query'] ?? [];
            $ref    = trim($params['ref'] ?? '');
            $orderId = (int)($params['order_id'] ?? 0);

            if (!$ref || $orderId <= 0) {
                return Response::badRequest('ref and order_id are required.');
            }

            // First check our DB — has the callback already confirmed it?
            $pending = $this->pdo->prepare("
                SELECT status FROM isk_pending_coopbank
                WHERE message_reference = ?
                LIMIT 1
            ");
            $pending->execute([$ref]);
            $row = $pending->fetch(\PDO::FETCH_ASSOC);

            if ($row) {
                $dbStatus = $row['status'];
                if ($dbStatus === 'successful' || $dbStatus === 'paid') {
                    return Response::success('Status fetched.', ['status' => 'successful']);
                }
                if ($dbStatus === 'failed') {
                    return Response::success('Status fetched.', ['status' => 'failed', 'reason' => 'Payment failed or cancelled.']);
                }
            }

            // Also check isk_orders directly
            $orderStmt = $this->pdo->prepare("
                SELECT payment_status FROM isk_orders WHERE id = ? LIMIT 1
            ");
            $orderStmt->execute([$orderId]);
            $orderRow = $orderStmt->fetch(\PDO::FETCH_ASSOC);
            if ($orderRow && $orderRow['payment_status'] === 'paid') {
                return Response::success('Status fetched.', ['status' => 'successful']);
            }
            if ($orderRow && $orderRow['payment_status'] === 'failed') {
                return Response::success('Status fetched.', ['status' => 'failed', 'reason' => 'Payment failed or cancelled.']);
            }

            // Actively resolve against CoopBank instead of only ever
            // waiting on the async callback — this branch used to be
            // entirely passive ("Skipped here to keep response fast;
            // webhook/callback updates DB"), so a slow/lost webhook left
            // the app polling "pending" until it gave up and timed out,
            // even though the payment had actually gone through. Same
            // gateway call already proven working for wallet top-ups
            // (WalletController::topupStatus()).
            // Unlike MpesaService::queryStatus() (which returns a graceful
            // {success:false} on auth/network failure), CoopBankGateway
            // throws on those same failures — so without this inner
            // try/catch, a transient CoopBank/network hiccup would bubble
            // up as a hard error to the customer mid-checkout instead of
            // just leaving the payment as "pending" for the next poll.
            $respCode = '-1';
            $respDesc = '';
            $status   = '';
            try {
                $config   = $this->payment->getMethodConfig('coopbank');
                $coopbank = PaymentGatewayFactory::make($this->pdo, 'coopbank', $config);
                $result   = $coopbank->queryStatus($ref);
                // ── CORRECTED FIELD NAMES ──────────────────────────────────
                // Co-op Bank returns MessageCode / MessageDescription / MessageDetails
                $respCode = (string) (
                    $result['MessageCode']
                    ?? $result['messageCode']
                    ?? $result['ResponseCode']
                    ?? $result['responseCode']
                    ?? '-1'
                );
                $respDesc = $result['MessageDescription']
                    ?? $result['messageDescription']
                    ?? $result['MessageDetails']
                    ?? $result['ResponseDescription']
                    ?? $result['responseDescription']
                    ?? '';
                $status   = strtoupper((string) ($result['status'] ?? ''));
            } catch (\Throwable $e) {
                // Leave everything "unresolved" — falls through to the
                // pending response below.
            }

            // Success
            if ($respCode === '0' || $status === 'SUCCESS') {
                // OrderService, not the bare model — so this also earns
                // loyalty points and sends the paid notification, same
                // as every other payment surface.
                $this->orderService->markAsPaid($orderId);
                try {
                    $this->pdo->prepare(
                        "UPDATE isk_pending_coopbank SET status = 'successful' WHERE message_reference = ?"
                    )->execute([$ref]);
                } catch (\Throwable $e) {}
                return Response::success('Status fetched.', ['status' => 'successful']);
            }

            // Mirrors CoopBankController::pollStatus() on the website
            // exactly (the working implementation). Co-op Bank signals a
            // declined/cancelled/failed STK prompt mainly through
            // ResponseCode and ResponseDescription — a literal
            // status:"FAILED"/"CANCELLED" string is rare in practice.
            // This branch previously only checked that literal $status
            // field, so the single most common real failure (the
            // customer cancelling the prompt on their phone, ResponseCode
            // 1032) was never recognized — it just kept reading as
            // "pending" until the app's own poll gave up and timed out.
            $descLower = strtolower($respDesc);
            $isPendingDesc = str_contains($descLower, 'being processed')
                || str_contains($descLower, 'transaction is pending')
                || $status === 'PENDING';

            $isCancelled = str_contains($descLower, 'cancelled')
                || str_contains($descLower, 'canceled')
                || $respCode === '1032'
                || $status === 'CANCELLED';

            $failCodes = ['1032', '2001', '1019', '1037', '1001', '1003', '1004'];

            if (!$isPendingDesc && ($isCancelled || in_array($respCode, $failCodes, true) || $status === 'FAILED')) {
                $reason = $isCancelled ? 'Payment was cancelled by user.' : ($respDesc ?: 'Payment was not completed.');
                $this->orderService->markAsFailed($orderId);
                try {
                    $this->pdo->prepare(
                        "UPDATE isk_pending_coopbank SET status = 'failed' WHERE message_reference = ?"
                    )->execute([$ref]);
                } catch (\Throwable $e) {}
                return Response::success('Status fetched.', ['status' => 'failed', 'reason' => $reason]);
            }

            // Still genuinely pending/ambiguous — leave everything as-is
            // rather than risk a false failure.
            return Response::success('Status fetched.', ['status' => 'pending']);

        } catch (Exception $e) {
            return Response::badRequest($e->getMessage());
        }
    }

    // ==========================================================
    // PAYMENT STATUS (Polling)
    // ==========================================================

    public function status(array $request): string
    {
        try {

            // Router::invokeHandler() calls $controller->$method($request,
            // $request['params']) — every other controller in this codebase
            // only declares the first parameter and reads $request['params']
            // from within it (the second positional arg is redundant and
            // silently dropped by PHP). This method previously declared a
            // single parameter named $params but bound to $request (the
            // FULL request array), then indexed it as if it were just the
            // URL params — order_id was never actually found, so this
            // endpoint returned "Invalid order ID." on every single call,
            // regardless of the real order id in the URL.
            $orderId = (int) ($request['params']['order_id'] ?? 0);
            $userId  = (int) ($request['auth']['id'] ?? 0);

            if ($orderId <= 0) {
                return Response::badRequest('Invalid order ID.');
            }

            // findById() didn't exist on this model at all (a second, stacked
            // bug — a fatal \Error, uncaught by the catch(Exception) below,
            // that always produced a generic 500). findForStatus() is the
            // real, user-scoped method used elsewhere for this exact purpose.
            $order = $this->order->findForStatus($userId, $orderId);

            if (!$order) {
                return Response::notFound('Order not found.');
            }

            // Already resolved — no need to re-query M-Pesa.
            if ($order['payment_status'] === 'paid') {
                return Response::success('Payment status fetched successfully.', [
                    'payment_status' => 'paid',
                ]);
            }
            if ($order['payment_status'] === 'failed') {
                return Response::success('Payment status fetched successfully.', [
                    'payment_status' => 'failed',
                ]);
            }

            // Actively resolve against Safaricom, mirroring the website's
            // MpesaController::pollStatus() exactly — the app was previously
            // relying purely on the async webhook to update payment_status,
            // which is why polling could sit on "pending" far longer than the
            // website (which self-heals every 5s poll even if the webhook is
            // slow or never arrives).
            $checkoutRequestId = $order['mpesa_checkout_request_id'] ?? null;

            if (empty($checkoutRequestId)) {
                return Response::success('Payment status fetched successfully.', [
                    'payment_status' => 'pending',
                ]);
            }

            $result = (new MpesaService())->queryStatus($checkoutRequestId);
            $data   = $result['data'] ?? [];
            // int, not string — matches the ResultCode comparison used by
            // every other M-Pesa status check in this codebase (wallet,
            // vendor subscription, contract, auction payments), so all five
            // surfaces resolve a given Safaricom response identically.
            $code   = isset($data['ResultCode']) ? (int) $data['ResultCode'] : null;

            if ($code === 0) {
                // OrderService::markAsPaid() — not the bare Order model — so
                // this success path also earns loyalty points and sends the
                // paid notification, matching every other payment surface
                // (wallet, webhooks). Previously called $this->order->
                // markAsPaid() directly, silently skipping both: since this
                // status-polling endpoint is what actually resolves most
                // checkout/retry M-Pesa payments in practice (see the comment
                // above on why polling, not just the webhook, is relied on),
                // orders paid through this path never earned any points.
                $this->orderService->markAsPaid($orderId);
                return Response::success('Payment status fetched successfully.', [
                    'payment_status' => 'paid',
                ]);
            }

            // Same definitive failure/cancellation codes as the website.
            if ($code !== null && in_array($code, [1032, 2001, 1019, 1037], true)) {
                $this->orderService->markAsFailed($orderId);
                return Response::success('Payment status fetched successfully.', [
                    'payment_status' => 'failed',
                ]);
            }

            return Response::success('Payment status fetched successfully.', [
                'payment_status' => 'pending',
            ]);

        } catch (Exception $e) {

            return Response::badRequest($e->getMessage());
        }
    }
}