<?php

declare(strict_types=1);

namespace Core\Services;

use PDO;

/**
 * --------------------------------------------------------------------------
 * CurrencyConversionService
 * --------------------------------------------------------------------------
 *
 * Mirrors the website's app\Services\CurrencyConverterService::toBase()
 * exactly: rates in isk_currency_settings are "per 1 KES", so converting
 * an amount FROM a given currency TO the KES base is amount / rate. KES
 * itself has an implicit rate of 1.0 and is never actually stored as a
 * row in isk_currency_settings — same convention already used by
 * api/Controllers/V3/Currency/CurrencyController::list().
 *
 * Used at vendor product create/update time so a vendor can type a price
 * in a currency of their choice (from the same DB-driven rate list the
 * customer-facing currency switcher already uses) while isk_products.price
 * stays in the single base currency (KES) every other price calculation
 * in the system (cart, checkout, order totals, search/sort) assumes.
 *
 */
class CurrencyConversionService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function toBase(float $amount, string $fromCurrency): float
    {
        $code = strtoupper(trim($fromCurrency));

        if ($code === '' || $code === 'KES') {
            return $amount;
        }

        $stmt = $this->pdo->prepare(
            "SELECT rate FROM isk_currency_settings WHERE code = ? LIMIT 1"
        );
        $stmt->execute([$code]);
        $rate = $stmt->fetchColumn();

        if (!$rate || (float) $rate <= 0) {
            return $amount;
        }

        return $amount / (float) $rate;
    }
}
