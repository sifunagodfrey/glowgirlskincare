<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Payments\Gateways;

use PDO;
use Exception;

/**
 * --------------------------------------------------------
 * MpesaGateway
 * --------------------------------------------------------
 *
 * Handles Mpesa STK Push for API payments.
 *
 * Flow:
 * 1. Generate OAuth token
 * 2. Send STK Push
 * 3. Store CheckoutRequestID in order
 * 4. Insert pending payment record
 *
 */

class MpesaGateway
{
    private PDO $pdo;
    private array $config;

    public function __construct(PDO $pdo, array $config)
    {
        $this->pdo = $pdo;
        $this->config = $config;
    }

    /**
     * --------------------------------------------------------
     * Charge Customer (STK Push)
     * --------------------------------------------------------
     */
    public function charge(array $data): array
    {
        $orderId = (int)$data['order_id'];
        $amount = (int) round((float) $data['amount']);
        $phone   = $this->formatPhone($data['phone']);
        $userId  = (int)$data['user_id'];

        $shortcode = $this->config['shortcode'] ?? null;
        $passkey   = $this->config['passkey'] ?? null;
        $callback  = $this->config['callback_url'] ?? null;
        $env       = strtolower($this->config['env'] ?? 'sandbox');

        if (!$shortcode || !$passkey || !$callback) {
            throw new Exception('Mpesa configuration incomplete.');
        }

        // --------------------------------------------------------
        // Generate Access Token
        // --------------------------------------------------------

        $accessToken = $this->generateAccessToken();

        if (!$accessToken) {
            throw new Exception('Failed to obtain Mpesa access token.');
        }

        // --------------------------------------------------------
        // Generate Password
        // --------------------------------------------------------

        $timestamp = date('YmdHis');
        $password  = base64_encode($shortcode . $passkey . $timestamp);

        // --------------------------------------------------------
        // Fetch Order
        // --------------------------------------------------------

        $stmt = $this->pdo->prepare("
            SELECT order_code
            FROM isk_orders
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->execute([$orderId]);

        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            throw new Exception('Order not found.');
        }

        $orderCode = $order['order_code'];

        // --------------------------------------------------------
        // STK Push Payload
        // --------------------------------------------------------

        $payload = [
            "BusinessShortCode" => $shortcode,
            "Password"          => $password,
            "Timestamp"         => $timestamp,
            "TransactionType"   => "CustomerPayBillOnline",
            "Amount"            => $amount,
            "PartyA"            => $phone,
            "PartyB"            => $shortcode,
            "PhoneNumber"       => $phone,
            "CallBackURL"       => $callback,
            "AccountReference"  => $orderCode,
            "TransactionDesc"   => "Order Payment"
        ];

        $url = $env === 'production'
            ? 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest'
            : 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';

        // --------------------------------------------------------
        // Send STK Push
        // --------------------------------------------------------

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer {$accessToken}",
                "Content-Type: application/json"
            ],
            // Previously unbounded — a hung connection to Safaricom could
            // block the checkout request indefinitely with no error surfaced
            // to the customer. Matches the timeouts added to MpesaService.
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);

        curl_close($ch);

        if ($error) {
            throw new Exception('STK Push failed: ' . $error);
        }

        $result = json_decode($response, true);

        if (!$result) {
            throw new Exception('Invalid Mpesa response: ' . $response);
        }

        if (!isset($result['CheckoutRequestID'])) {
            throw new Exception('Mpesa STK error: ' . json_encode($result));
        }

        $checkoutId = $result['CheckoutRequestID'];

        // --------------------------------------------------------
        // Store CheckoutRequestID
        // --------------------------------------------------------

        $this->pdo->prepare("
            UPDATE isk_orders
            SET mpesa_checkout_request_id = ?,
                phone = ?,
                payment_status = 'pending',
                updated_at = NOW()
            WHERE id = ?
        ")->execute([$checkoutId, $phone, $orderId]);

        // --------------------------------------------------------
        // Insert Pending Payment
        // --------------------------------------------------------

        $methodStmt = $this->pdo->prepare("
            SELECT id
            FROM isk_payment_methods
            WHERE slug = 'mpesa'
            LIMIT 1
        ");

        $methodStmt->execute();
        $methodId = (int)$methodStmt->fetchColumn();

        if ($methodId) {

            $this->pdo->prepare("
                INSERT INTO isk_payments (
                    user_id,
                    order_id,
                    amount,
                    method_id,
                    status,
                    reference,
                    created_at
                )
                VALUES (?, ?, ?, ?, 'pending', ?, NOW())
            ")->execute([
                $userId,
                $orderId,
                $amount,
                $methodId,
                $checkoutId
            ]);
        }

        return [
            'status' => 'pending',
            'ref'    => $checkoutId
        ];
    }

    /**
     * --------------------------------------------------------
     * Generate OAuth Token
     * --------------------------------------------------------
     */
   private function generateAccessToken(): ?string
{
    $consumerKey    = $this->config['consumer_key'] ?? null;
    $consumerSecret = $this->config['consumer_secret'] ?? null;
    $env            = strtolower($this->config['env'] ?? 'sandbox');

    if (!$consumerKey || !$consumerSecret) {
        throw new Exception('Mpesa credentials missing.');
    }

    $url = $env === 'production'
        ? 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials'
        : 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

    $credentials = base64_encode($consumerKey . ':' . $consumerSecret);

    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Basic {$credentials}"
        ],
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        throw new Exception('Mpesa token request failed: ' . curl_error($ch));
    }

    curl_close($ch);

    $data = json_decode($response, true);

    return $data['access_token'] ?? null;
}

    /**
     * --------------------------------------------------------
     * Format Phone Number
     * --------------------------------------------------------
     */
    private function formatPhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);

        if (str_starts_with($phone, '0')) {
            return '254' . substr($phone, 1);
        }

        if (str_starts_with($phone, '7')) {
            return '254' . $phone;
        }

        if (str_starts_with($phone, '254')) {
            return $phone;
        }

        throw new Exception('Invalid Mpesa phone number.');
    }
}