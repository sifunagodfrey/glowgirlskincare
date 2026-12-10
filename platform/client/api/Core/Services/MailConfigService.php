<?php

declare(strict_types=1);

namespace Core\Services;

use PDO;
use Exception;

class MailConfigService
{
    public static function load(PDO $pdo): void
    {
        try {

            $stmt = $pdo->query("
                SELECT sender_name, sender_email, api_key
                FROM isk_brevo_settings
                ORDER BY id DESC
                LIMIT 1
            ");

            $settings = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$settings) {
                return;
            }

            $GLOBALS['config']['email'] = [
                'from_name'  => $settings['sender_name'],
                'from_email' => $settings['sender_email'],
                'api_key'    => $settings['api_key']
            ];

        } catch (Exception $e) {

            $logDir = __DIR__ . '/../../storage/logs';

            if (!is_dir($logDir)) {
                mkdir($logDir, 0775, true);
            }

            file_put_contents(
                $logDir . '/mail.log',
                '[' . date('Y-m-d H:i:s') . '] MailConfig error: ' . $e->getMessage() . PHP_EOL,
                FILE_APPEND
            );
        }
    }
}