<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V3\Currency;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;

/**
 * --------------------------------------------------------------------------
 * CurrencyController (v3)
 * --------------------------------------------------------------------------
 *
 * Public — exposes the same currency list + rates the website's
 * CurrencyConverterService/topbar switcher uses (app\Services\
 * CurrencyConverterService), so the mobile app can convert and display
 * prices in the user's chosen currency without needing its own copy of
 * the rates. KES is the base currency (rate 1.0) and is always included
 * even though it has no row in isk_currency_settings, matching the
 * website's fallback behaviour exactly.
 *
 * Route:
 *   GET /api/v3/currencies  [public]  → list()
 *
 */
class CurrencyController
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function list(): string
    {
        try {

            $stmt = $this->pdo->query("SELECT code, rate, symbol FROM isk_currency_settings");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $fallbackSymbols = ['KES' => 'KSh', 'USD' => '$', 'EUR' => '€', 'GBP' => '£'];

            $currencies = [
                [
                    'code'   => 'KES',
                    'rate'   => 1.0,
                    'symbol' => 'KSh',
                ],
            ];

            foreach ($rows as $row) {
                if ($row['code'] === 'KES') {
                    continue;
                }

                $currencies[] = [
                    'code'   => $row['code'],
                    'rate'   => (float) $row['rate'],
                    'symbol' => $row['symbol'] ?: ($fallbackSymbols[$row['code']] ?? $row['code']),
                ];
            }

            return Response::success('Currencies fetched successfully.', [
                'currencies' => $currencies,
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch currencies.');
        }
    }
}
