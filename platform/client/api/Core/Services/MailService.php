<?php

declare(strict_types=1);

namespace Core\Services;

use Exception;

class MailService
{
    public function send(string $to, string $subject, string $htmlBody): array
    {
        $config = $GLOBALS['config']['email'] ?? null;

        if (!$config) {
            $this->log('Email configuration missing');

            return [
                'success' => false,
                'message' => 'Email configuration not loaded.'
            ];
        }

        try {

            $payload = [
                "sender" => [
                    "name"  => $config['from_name'],
                    "email" => $config['from_email']
                ],
                "to" => [
                    [
                        "email" => $to
                    ]
                ],
                "subject" => $subject,
                "htmlContent" => $htmlBody
            ];

            $ch = curl_init();

            curl_setopt_array($ch, [
                CURLOPT_URL => "https://api.brevo.com/v3/smtp/email",
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => [
                    "api-key: {$config['api_key']}",
                    "Content-Type: application/json"
                ],
                CURLOPT_RETURNTRANSFER => true
            ]);

            $response = curl_exec($ch);
            $error = curl_error($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($error) {
                $this->log($error);

                return [
                    'success' => false,
                    'message' => 'Email sending failed'
                ];
            }

            // A cURL-level success only means the HTTP request itself
            // completed — it says nothing about whether Brevo actually
            // accepted the email. Brevo returns 2xx on success and 4xx/5xx
            // (with a JSON {message, code} body) on rejection — bad API
            // key, unauthorized sending IP, quota exceeded, invalid sender,
            // etc. This was never checked, so every rejected send was
            // silently reported as 'success' with no trace anywhere.
            if ($httpCode < 200 || $httpCode >= 300) {
                $reason = $response;
                $decoded = json_decode((string) $response, true);
                if (is_array($decoded) && isset($decoded['message'])) {
                    $reason = $decoded['message'];
                }
                $this->log("Brevo rejected the email (HTTP {$httpCode}): {$reason}");

                return [
                    'success' => false,
                    'message' => "Email rejected by provider: {$reason}"
                ];
            }

            return [
                'success' => true,
                'message' => 'Email sent successfully'
            ];

        } catch (Exception $e) {

            $this->log($e->getMessage());

            return [
                'success' => false,
                'message' => 'Email delivery failed'
            ];
        }
    }

    private function log(string $message): void
    {
        $logDir = __DIR__ . '/../../storage/logs';
        $logFile = $logDir . '/mail.log';

        if (!is_dir($logDir)) {
            mkdir($logDir, 0775, true);
        }

        $entry = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;

        file_put_contents($logFile, $entry, FILE_APPEND);
    }
}