<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V3\Customer;

use PDO;
use Throwable;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\Wallet;
use Isokoni\Api\Models\User;
use Core\Services\NotificationEmailService;
use Core\Services\AdminNotificationService;

/**
 * --------------------------------------------------------------------------
 * WalletWithdrawalController (v3)
 * --------------------------------------------------------------------------
 *
 * Customer withdraws their own wallet balance out (distinct from
 * VendorEarningsController::requestWithdrawal(), which is a vendor pulling
 * out sales earnings — a different table, different feature entirely).
 *
 * Mirrors the web client portal's already-working
 * Client\WalletController::processWithdraw():
 *   - Debits the wallet IMMEDIATELY (so the balance can't be double-spent
 *     while the request sits awaiting admin processing) — unlike vendor
 *     withdrawals, which only debit once admin approves.
 *   - There is no separate "pending withdrawal" table for customers; the
 *     debit transaction itself (reference prefixed "WDR-") *is* the record.
 *
 * Route:
 *   POST /api/v3/wallet/withdraw  [auth]  → withdraw()
 *   Body: { amount, method: "Mpesa"|"Bank Transfer", phone?, bank_name?, account_number?, account_name? }
 *
 */
class WalletWithdrawalController
{
    private PDO    $pdo;
    private Wallet $wallet;
    private User   $user;

    public function __construct(PDO $pdo)
    {
        $this->pdo    = $pdo;
        $this->wallet = new Wallet($pdo);
        $this->user   = new User($pdo);
    }

    public function withdraw(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $body   = $request['body'] ?? [];

            $validation = Validator::validate($body, [
                'amount'         => 'required|numeric|min:100',
                'method'         => 'required|in:Mpesa,Bank Transfer',
                'phone'          => 'nullable|min:9',
                'account_number' => 'nullable',
                'account_name'   => 'nullable|max:100',
                'bank_name'      => 'nullable|max:100',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Validation failed.', array_keys($validation['errors']));
            }

            $amount = (float) $body['amount'];
            $method = (string) $body['method'];

            // The Validator has no required_if — this is the manual equivalent
            // of WalletWithdrawRequest's "phone required_if method=Mpesa" rule.
            if ($method === 'Mpesa' && empty($body['phone'])) {
                return Response::validationError('Validation failed.', ['phone']);
            }

            if ($method === 'Bank Transfer' && (empty($body['bank_name']) || empty($body['account_number']))) {
                return Response::badRequest('Bank name and account number are required for bank transfer withdrawals.');
            }

            $details = $method === 'Mpesa'
                ? 'Mpesa ' . $body['phone']
                : 'Bank Transfer — ' . $body['bank_name'] . ' / ' . $body['account_number'];

            $reference = 'WDR-' . $userId . '-' . date('YmdHis');

            try {
                $debited = $this->wallet->debit(
                    $userId,
                    $amount,
                    'Withdrawal requested: ' . $details,
                    null,
                    $reference
                );
            } catch (Exception $e) {
                // e.g. "Your wallet is currently frozen..."
                return Response::badRequest($e->getMessage());
            }

            if (!$debited) {
                return Response::badRequest('Insufficient wallet balance.');
            }

            // The JWT payload only carries {id, email, role_id} — never
            // first_name — so a real lookup is needed for personalization.
            $user = $this->user->findById($userId) ?? [];

            try {
                (new NotificationEmailService())->withdrawSubmitted(
                    $user,
                    $amount,
                    $method,
                    $reference
                );
            } catch (Throwable $e) {}

            try {
                $name = $user['first_name'] ?? 'A customer';
                AdminNotificationService::notify(
                    $this->pdo,
                    'Wallet withdrawal request submitted',
                    "{$name} has requested a withdrawal of KES " . number_format($amount, 2) . " via {$method}.",
                    '/manage/wallet',
                    $userId
                );
            } catch (Throwable $e) {}

            $balance = $this->wallet->getByUserId($userId);

            return Response::success(
                'Withdrawal request submitted (ref: ' . $reference . '). Processing takes 1-2 business days.',
                [
                    'reference'      => $reference,
                    'amount'         => $amount,
                    'wallet_balance' => $balance['balance'],
                ]
            );

        } catch (Exception $e) {
            return Response::serverError('Failed to submit withdrawal request.');
        }
    }
}
