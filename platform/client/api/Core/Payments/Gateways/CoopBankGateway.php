<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Payments\Gateways;

use PDO;
use Exception;

/**
 * --------------------------------------------------------
 * CoopBankGateway
 * --------------------------------------------------------
 *
 * Handles Co-op Bank STK Push ("Send Money" / MCoop Cash)
 * for API payments at checkout.
 *
 * Sub-methods available:
 *   send_money   → STK push to MCoop Cash app
 *   bank_transfer → Show bank details, mark order as pending manual verification
 *   card         → Not in this Co-op API subscription (disabled, shows "soon")
 *
 * Flow (send_money):
 *   1. Get OAuth token (client_credentials)
 *   2. POST STK push with MessageReference
 *   3. Store MessageReference in isk_orders.coop_message_reference
 *   4. Insert into isk_pending_coopbank
 *   5. Return { ref: MessageReference, sub: 'send_money' }
 *
 * Flow (bank_transfer):
 *   1. No API call needed
 *   2. Mark order as pending_bank_transfer
 *   3. Return merchant bank details for display
 *
 * --------------------------------------------------------
 */

class CoopBankGateway
{
    private PDO    $pdo;
    private array  $config;

    // ── Config values loaded from isk_payment_methods.config ──────────────────
    private string $basicAuth;
    private string $operatorCode;
    private string $userId;
    private string $merchantAccount;
    private string $merchantName;
    private string $merchantBank;
    private string $merchantBankCode;
    private string $merchantBranch;
    private string $currency;
    private string $tokenUrl;
    private string $stkUrl;
    private string $stkStatusUrl;
    private string $stkCallbackUrl;

    private ?string $accessToken = null;

    public function __construct(PDO $pdo, array $config)
    {
        $this->pdo    = $pdo;
        $this->config = $config;
        $this->loadConfig();
    }

    private function loadConfig(): void
    {
        $c = $this->config;

        $this->basicAuth         = $c['basic_auth']             ?? '';
        $this->operatorCode      = $c['operator_code']          ?? 'ISOKONI';
        $this->userId            = $c['user_id']                ?? 'ISOKONI';
        $this->merchantAccount   = $c['merchant_account']       ?? '';
        $this->merchantName      = $c['merchant_name']          ?? 'ISOKONI LIMITED';
        $this->merchantBank      = $c['merchant_bank']          ?? 'Co-operative Bank of Kenya';
        $this->merchantBankCode  = $c['merchant_bank_code']     ?? '011';
        $this->merchantBranch    = $c['merchant_branch']        ?? '';
        $this->currency          = $c['currency']               ?? 'KES';
        $this->tokenUrl          = $c['token_url']              ?? 'https://openapi.co-opbank.co.ke/token';
        $this->stkUrl            = $c['stk_url']                ?? 'https://openapi.co-opbank.co.ke/FT/stk/1.0.0';
        $this->stkStatusUrl      = $c['stk_status_url']         ?? 'https://openapi.co-opbank.co.ke/Enquiry/STK/1.0.0/';
        $this->stkCallbackUrl    = $c['stk_callback_url']       ?? '';
    }

    // ==========================================================
    // CHARGE — implements the same interface as MpesaGateway
    //
    // $data keys:
    //   order_id  int
    //   amount    float
    //   phone     string  (required for send_money, ignored for bank_transfer)
    //   user_id   int
    //   sub       string  'send_money' | 'bank_transfer' | 'card'
    // ==========================================================

    public function charge(array $data): array
    {
        $sub = $data['sub'] ?? 'send_money';

        return match ($sub) {
            'send_money'    => $this->sendMoney($data),
            'bank_transfer' => $this->bankTransfer($data),
            default         => throw new Exception("Unsupported CoopBank sub-method: {$sub}"),
        };
    }

    // ─── Send Money (STK Push) ────────────────────────────────────────────────

    private function sendMoney(array $data): array
    {
        $orderId   = (int)   $data['order_id'];
        $amount    = (float) $data['amount'];
        $phone     = $this->formatPhone($data['phone'] ?? '');
        $orderCode = $data['order_code'] ?? 'ORD-' . $orderId;

        if (!$phone) {
            throw new Exception('Phone number is required for MCoop Cash payment.');
        }

        $msgRef = $this->msgRef();
        $token  = $this->getAccessToken();

        $payload = [
            'MessageReference'    => $msgRef,
            'CallBackUrl'         => $this->stkCallbackUrl,
            'OperatorCode'        => $this->operatorCode,
            'TransactionCurrency' => $this->currency,
            'mobileNumber'        => $phone,
            'Narration'           => $this->merchantName,
            'Amount'              => round($amount, 2),
            'MessageDateTime'     => date('c'),
            'OtherDetails'        => [
                ['Name' => 'OrderCode', 'Value' => $orderCode],
            ],
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->stkUrl,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $raw   = curl_exec($ch);
        $error = curl_error($ch);
        $code  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($error || $code >= 400) {
            throw new Exception('CoopBank STK push failed: ' . ($error ?: $raw));
        }

        $response = json_decode($raw, true) ?? [];

        // ── Store pending record for polling ──────────────────────────────────
        $this->pdo->prepare("
            INSERT INTO isk_pending_coopbank
                (order_id, message_reference, phone, amount, status, created_at)
            VALUES (?, ?, ?, ?, 'pending', NOW())
        ")->execute([$orderId, $msgRef, $phone, $amount]);

        return [
            'ref'               => $msgRef,
            'sub'               => 'send_money',
            'gateway_response'  => $response,
        ];
    }

    // ─── Bank Transfer ────────────────────────────────────────────────────────
    // No API call. Mark order as pending_bank_transfer and return bank details.

    private function bankTransfer(array $data): array
    {
        $orderId   = (int)$data['order_id'];
        $orderCode = $data['order_code'] ?? 'ORD-' . $orderId;

        // Mark the order payment status as pending_bank_transfer
        $this->pdo->prepare("
            UPDATE isk_orders
            SET payment_status = 'pending_bank_transfer',
                updated_at     = NOW()
            WHERE id = ?
        ")->execute([$orderId]);

        return [
            'ref'          => null,
            'sub'          => 'bank_transfer',
            'bank_details' => [
                'bank'            => $this->merchantBank,
                'account_name'    => $this->merchantName,
                'account_number'  => $this->merchantAccount,
                'bank_code'       => $this->merchantBankCode,
                'branch'          => $this->merchantBranch,
                'currency'        => $this->currency,
                'reference'       => $orderCode,
            ],
        ];
    }

    // ─── STK Status Polling ───────────────────────────────────────────────────
    // Called by PaymentController::status() when gateway = coopbank

    public function queryStatus(string $messageReference): array
    {
        $token = $this->getAccessToken();

        $payload = [
            'MessageReference' => $messageReference,
            'UserID'           => $this->userId,
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->stkStatusUrl,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            // Was 15s with no error/status checking at all — the
            // website's CoopBankService uses Http::timeout(30) for every
            // single Co-op Bank call (token, STK push, status query) and
            // that's the one proven to actually get real-world responses
            // back. A too-short timeout here would silently return
            // curl_exec()=false -> json_decode(false)=null -> [], which
            // reads identically to "ambiguous/still pending" — every
            // single status check would time out this way with zero
            // trace of why, exactly matching "no confirmation received"
            // on every payment regardless of whether it actually
            // succeeded on Co-op Bank's side.
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $raw       = curl_exec($ch);
        $error     = curl_error($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($error) {
            error_log(sprintf(
                'CoopBankGateway::queryStatus failed for ref=%s: cURL error: %s',
                $messageReference,
                $error
            ));
            return [];
        }

        $decoded = json_decode((string) $raw, true);

        if (!is_array($decoded)) {
            error_log(sprintf(
                'CoopBankGateway::queryStatus for ref=%s got HTTP %d with unparseable body: %s',
                $messageReference,
                $httpCode,
                substr((string) $raw, 0, 500)
            ));
            return [];
        }

        return $decoded;
    }

    // ─── OAuth Token ─────────────────────────────────────────────────────────

    private function getAccessToken(): string
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->tokenUrl,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => 'grant_type=client_credentials',
            CURLOPT_HTTPHEADER     => [
                'Authorization: Basic ' . $this->basicAuth,
                'Content-Type: application/x-www-form-urlencoded',
            ],
            CURLOPT_RETURNTRANSFER => true,
            // Matches the website's Http::timeout(30)->connectTimeout(15)
            // — was 15s total here, half of what the working
            // implementation actually uses for this exact call.
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 30,
        ]);

        $raw      = curl_exec($ch);
        $error    = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($error) {
            error_log('CoopBankGateway::getAccessToken cURL error: ' . $error);
            throw new Exception('CoopBank: failed to get access token: ' . $error);
        }

        $data               = json_decode((string) $raw, true) ?? [];
        $this->accessToken  = $data['access_token'] ?? null;

        if (!$this->accessToken) {
            error_log(sprintf(
                'CoopBankGateway::getAccessToken got HTTP %d with no access_token in body: %s',
                $httpCode,
                substr((string) $raw, 0, 500)
            ));
            throw new Exception('CoopBank: access_token missing in token response.');
        }

        return $this->accessToken;
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function formatPhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        }
        return $phone;
    }

    private function msgRef(string $prefix = 'ISK'): string
    {
        return $prefix . date('ymdHis') . rand(10, 99);
    }
}