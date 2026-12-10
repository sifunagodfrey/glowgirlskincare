<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Customer;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Wallet;
use Isokoni\Api\Core\Services\MpesaService;
use Isokoni\Api\Core\Services\CoopBankService;

/**
 * --------------------------------------------------------------------------
 * WalletController
 * --------------------------------------------------------------------------
 *
 * Customer wallet management.
 *
 * Routes (all require auth middleware):
 *   GET  /api/v2/wallet/balance            → balance()        current balance + recent tx
 *   GET  /api/v2/wallet/transactions       → transactions()   full credit/debit history
 *   POST /api/v2/wallet/topup/mpesa        → topupMpesa()     initiate M-Pesa STK push
 *   POST /api/v2/wallet/topup/coopbank     → topupCoopbank()  initiate CoopBank STK push
 *   GET  /api/v2/wallet/topup/status       → topupStatus()    poll pending top-up result
 *
 * Top-up Flow (same for both gateways):
 *   1. Customer POSTs phone + amount
 *   2. STK push sent to customer's phone
 *   3. Pending record stored in DB (status = pending)
 *   4. Customer approves on phone
 *   5. Gateway posts callback to webhook → wallet credited automatically
 *   6. App polls GET /wallet/topup/status every 3s to detect completion
 *
 * Webhook Handlers:
 *   M-Pesa:   POST /api/v1/webhooks/mpesa    (PaymentWebhookController::mpesa)
 *   CoopBank: POST /api/v1/webhooks/coopbank (PaymentWebhookController::coopbank)
 *
 * DB Tables required (run wallet_tables.sql):
 *   isk_wallets
 *   isk_wallet_transactions
 *   isk_pending_wallet_mpesa
 *   isk_pending_wallet_coopbank
 *
 * IMPORTANT — update CoopBank callback URL in DB before going live:
 *   UPDATE isk_payment_methods
 *   SET config = JSON_SET(config, '$.stk_callback_url',
 *       'https://isokoni.com/api/v1/webhooks/coopbank')
 *   WHERE slug = 'coopbank';
 *
 */
class WalletController
{
    private PDO    $pdo;
    private Wallet $wallet;

    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->wallet = new Wallet($pdo);
    }

    // ==========================================================
    // BALANCE
    // GET /wallet/balance  [auth]
    // ==========================================================

    public function balance(array $request): string
    {
        try {

            $userId  = (int) ($request['auth']['id'] ?? 0);
            $balance = $this->wallet->getByUserId($userId);

            $recent = $this->wallet->getTransactions($userId, [
                'page'     => 1,
                'per_page' => 3,
            ]);

            return Response::success('Wallet balance fetched.', [
                'wallet'              => $balance,
                'recent_transactions' => $recent['data'],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch wallet balance.');
        }
    }

    // ==========================================================
    // TRANSACTION HISTORY
    // GET /wallet/transactions  [auth]
    // ==========================================================

    public function transactions(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $validation = Validator::validate($query, [
                'type'     => 'nullable|in:credit,debit,refund,reversal',
                'page'     => 'nullable|integer',
                'per_page' => 'nullable|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Invalid query parameters.', array_keys($validation['errors']));
            }

            $result = $this->wallet->getTransactions($userId, [
                'type'     => $query['type']     ?? null,
                'page'     => $query['page']     ?? 1,
                'per_page' => $query['per_page'] ?? 15,
            ]);

            return Response::paginated($result, 'Wallet transactions fetched.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch transactions.');
        }
    }

    // ==========================================================
    // TOP UP VIA M-PESA
    // POST /wallet/topup/mpesa  [auth]
    // Body: { phone: "07XXXXXXXX", amount: 100 }
    // ==========================================================

    public function topupMpesa(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'amount' => 'required|numeric',
                'phone'  => 'required|min:9',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $amount = (float) $body['amount'];

            if ($amount < Wallet::MIN_TOPUP) {
                return Response::badRequest(
                    'Minimum top-up amount is KES ' . number_format(Wallet::MIN_TOPUP, 2) . '.'
                );
            }

            $phone = $this->formatPhone($body['phone']);

            if (!$phone) {
                return Response::badRequest('Invalid phone number. Use format: 07XXXXXXXX or 254XXXXXXXXX');
            }

            $mpesa  = new MpesaService();
            $result = $mpesa->stkPush(
                phone:       $phone,
                amount:      $amount,
                reference:   'WALLET-' . $userId . '-' . time(),
                description: 'Isokoni Wallet Top-up'
            );

            if (!($result['success'] ?? false)) {
                return Response::badRequest(
                    'M-Pesa payment initiation failed. Please try again.',
                    ['mpesa_error' => $result['error'] ?? 'Unknown error']
                );
            }

            $checkoutRequestId = $result['data']['CheckoutRequestID'] ?? null;

            if ($checkoutRequestId) {
                $this->wallet->storePendingTopup($userId, $checkoutRequestId, $amount, $phone);
            }

            return Response::success(
                'M-Pesa STK push sent. Approve the prompt on your phone.',
                [
                    'gateway'              => 'mpesa',
                    'checkout_request_id'  => $checkoutRequestId,
                    'amount'               => $amount,
                    'phone'                => $phone,
                    'status'               => 'pending',
                ]
            );

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // TOP UP VIA COOPBANK (Co-opay)
    // POST /wallet/topup/coopbank  [auth]
    // Body: { phone: "07XXXXXXXX", amount: 100 }
    // ==========================================================

    public function topupCoopbank(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'amount' => 'required|numeric',
                'phone'  => 'required|min:9',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $amount = (float) $body['amount'];

            if ($amount < Wallet::MIN_TOPUP) {
                return Response::badRequest(
                    'Minimum top-up amount is KES ' . number_format(Wallet::MIN_TOPUP, 2) . '.'
                );
            }

            $phone = $this->formatPhone($body['phone']);

            if (!$phone) {
                return Response::badRequest('Invalid phone number. Use format: 07XXXXXXXX or 254XXXXXXXXX');
            }

            // Generate unique MessageReference for CoopBank
            // Used to match this request when the webhook fires
            $messageReference = 'WLTCOOP-' . $userId . '-' . time();

            $coopbank = new CoopBankService();
            $result   = $coopbank->stkPush(
                phone:     $phone,
                amount:    $amount,
                reference: $messageReference,
                narration: 'Isokoni Wallet Top-up'
            );

            if (!($result['success'] ?? false)) {
                return Response::badRequest(
                    'CoopBank payment initiation failed. Please try again.',
                    ['coopbank_error' => $result['error'] ?? 'Unknown error']
                );
            }

            // Store pending record so webhook can match and credit wallet
            $this->wallet->storePendingCoopbankTopup(
                $userId,
                $messageReference,
                $amount,
                $phone
            );

            return Response::success(
                'CoopPay STK push sent. Approve the prompt on your phone.',
                [
                    'gateway'           => 'coopbank',
                    'message_reference' => $messageReference,
                    'amount'            => $amount,
                    'phone'             => $phone,
                    'status'            => 'pending',
                ]
            );

        } catch (Exception $e) {
            return Response::serverError($e->getMessage());
        }
    }

    // ==========================================================
    // TOP-UP STATUS (polling)
    // GET /wallet/topup/status?gateway=mpesa&reference=xxx  [auth]
    //
    // App polls this every 3 seconds after initiating top-up.
    // Returns status: pending | completed | failed
    // ==========================================================

    public function topupStatus(array $request): string
    {
        try {

            $userId  = (int) ($request['auth']['id'] ?? 0);
            $query   = $request['query'] ?? [];
            $gateway = $query['gateway']   ?? null;    // 'mpesa' or 'coopbank'
            $ref     = $query['reference'] ?? null;    // checkout_request_id or message_reference

            if (!$gateway || !$ref) {
                return Response::badRequest('gateway and reference query parameters are required.');
            }

            if (!in_array($gateway, ['mpesa', 'coopbank'], true)) {
                return Response::badRequest('gateway must be mpesa or coopbank.');
            }

            if ($gateway === 'mpesa') {
                $row = $this->wallet->findPendingTopupByUser($ref, $userId);
            } else {
                $row = $this->wallet->findPendingCoopbankTopupByUser($ref, $userId);
            }

            if (!$row) {
                return Response::notFound('Top-up request not found.');
            }

            // Actively resolve against Safaricom when still pending,
            // mirroring the website's M-Pesa polling and the same
            // pattern already used for orders/subscriptions — the app
            // was otherwise relying purely on the async webhook, which
            // is why polling could sit on "pending" far longer than the
            // website. Crediting a wallet twice is a real-money bug, not
            // just a display glitch, so the actual credit happens inside
            // a locked transaction that re-checks status = 'pending'
            // immediately before crediting — safe even if the webhook
            // processes the same callback concurrently.
            if ($gateway === 'mpesa' && $row['status'] === 'pending') {
                $mpesa  = new MpesaService();
                $result = $mpesa->queryStatus($ref);
                $data   = $result['data'] ?? [];
                $code   = isset($data['ResultCode']) ? (int) $data['ResultCode'] : null;

                if ($code === 0) {
                    $this->pdo->beginTransaction();
                    try {
                        $lock = $this->pdo->prepare("
                            SELECT status FROM isk_pending_wallet_mpesa
                            WHERE checkout_request_id = ? FOR UPDATE
                        ");
                        $lock->execute([$ref]);
                        if ($lock->fetchColumn() === 'pending') {
                            $this->wallet->credit(
                                $userId,
                                (float) $row['amount'],
                                $ref,
                                'M-Pesa wallet top-up'
                            );
                            $this->wallet->markTopupStatus($ref, 'completed');
                        }
                        $this->pdo->commit();
                        $row['status'] = 'completed';
                    } catch (Exception $e) {
                        $this->pdo->rollBack();
                    }
                } elseif (in_array($code, [1032, 2001, 1019, 1037], true)) {
                    $this->wallet->markTopupStatus($ref, 'failed');
                    $row['status'] = 'failed';
                }
                // Otherwise still pending — leave status as-is.
            }

            // Same active-query fix for Co-op Bank — this branch was
            // previously 100% passive (comment literally said "Skipped
            // here to keep response fast; webhook/callback updates DB"),
            // so a slow/lost webhook left the app polling "pending"
            // forever with no way to ever resolve on its own.
            if ($gateway === 'coopbank' && $row['status'] === 'pending') {
                $config  = (new \Isokoni\Api\Models\Payment($this->pdo))->getMethodConfig('coopbank');
                $coopbank = \Isokoni\Api\Core\Payments\PaymentGatewayFactory::make($this->pdo, 'coopbank', $config);
                $result  = $coopbank->queryStatus($ref);

                $respCode = (string) ($result['ResponseCode'] ?? $result['responseCode'] ?? '-1');
                $respDesc = (string) ($result['ResponseDescription'] ?? $result['responseDescription'] ?? '');
                $status   = strtoupper((string) ($result['status'] ?? ''));

                if ($respCode === '0' || $status === 'SUCCESS') {
                    $this->pdo->beginTransaction();
                    try {
                        $lock = $this->pdo->prepare("
                            SELECT status FROM isk_pending_wallet_coopbank
                            WHERE message_reference = ? FOR UPDATE
                        ");
                        $lock->execute([$ref]);
                        if ($lock->fetchColumn() === 'pending') {
                            $this->wallet->credit(
                                $userId,
                                (float) $row['amount'],
                                $ref,
                                'CoopBank wallet top-up'
                            );
                            $this->wallet->markCoopbankTopupStatus($ref, 'completed');
                        }
                        $this->pdo->commit();
                        $row['status'] = 'completed';
                    } catch (Exception $e) {
                        $this->pdo->rollBack();
                    }
                } else {
                    // Mirrors CoopBankController::pollStatus() on the
                    // website (the working implementation) — Co-op Bank
                    // signals a declined/cancelled/failed STK prompt
                    // mainly through ResponseCode/ResponseDescription, not
                    // a literal status:"FAILED" string. Checking only
                    // $status (as this used to) meant the single most
                    // common real failure — the customer cancelling the
                    // prompt on their phone, ResponseCode 1032 — was never
                    // recognized, so it just read as pending forever.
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
                        $this->wallet->markCoopbankTopupStatus($ref, 'failed');
                        $row['status'] = 'failed';
                    }
                    // Otherwise still pending/ambiguous — leave status
                    // as-is rather than risk a false failure.
                }
            }

            $balance = $this->wallet->getByUserId($userId);

            return Response::success('Top-up status fetched.', [
                'gateway'  => $gateway,
                'status'   => $row['status'],          // pending | completed | failed
                'amount'   => (float) $row['amount'],
                'balance'  => $balance['balance'],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch top-up status.');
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
