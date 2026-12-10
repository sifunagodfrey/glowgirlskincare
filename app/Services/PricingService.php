<?php

/* -------------------
   Prices for the POS and the website. Selling price is what the
   customer pays (sale_price column); strike-through price is shown
   crossed out (price column); min_price is the lowest negotiable
   price. UGX figures that are NULL fall back to the KES figure
   converted using su_settings.exchange_rate_kes_ugx. The rate is
   stored on each order at sale time, so reports never depend on
   today's rate.
------------------- */

namespace App\Services;

use App\Models\Core\Setting;
use App\Models\Manage\Products\Product;
use App\Models\Manage\Products\ProductVariant;

class PricingService
{
    // ---------------
    // Current rate: UGX per 1 KES. 0 when unset.
    // ---------------
    public function exchangeRate(): float
    {
        return (float) (Setting::get('exchange_rate_kes_ugx', '0') ?? 0);
    }

    public function hasExchangeRate(): bool
    {
        return $this->exchangeRate() > 0;
    }

    // ---------------
    // What the customer pays. In UGX: variant's UGX column first, then
    // product's UGX column, then convert the KES figure at the stored
    // rate.
    // ---------------
    public function sellingPrice(Product $product, ?ProductVariant $variant, string $currency = 'KES'): float
    {
        if ($currency !== 'UGX') {
            return (float) ($variant?->sale_price ?? $variant?->price ?? $product->sale_price ?? $product->price ?? 0);
        }

        if ($variant) {
            if ($variant->sale_price_ugx !== null) return (float) $variant->sale_price_ugx;
            if ($variant->price_ugx !== null)      return (float) $variant->price_ugx;
        }
        if ($product->sale_price_ugx !== null) return (float) $product->sale_price_ugx;
        if ($product->price_ugx !== null)      return (float) $product->price_ugx;

        $kes = (float) ($variant?->sale_price ?? $variant?->price ?? $product->sale_price ?? $product->price ?? 0);

        return $this->convertKesToUgx($kes);
    }

    // ---------------
    // Crossed-out "was" price. Null when there is no strike-through,
    // or when the stored strike is not actually higher than the
    // selling price.
    // ---------------
    public function strikePrice(Product $product, ?ProductVariant $variant, string $currency = 'KES'): ?float
    {
        $selling = $this->sellingPrice($product, $variant, $currency);

        if ($currency === 'UGX') {
            $candidates = [
                $variant?->sale_price_ugx !== null ? $variant?->price_ugx : null,
                $product->sale_price_ugx !== null ? $product->price_ugx : null,
            ];
            $strike = collect($candidates)->filter(fn ($v) => $v !== null)->first();
        } else {
            $strike = $variant?->sale_price !== null
                ? $variant?->price
                : ($product->sale_price !== null ? $product->price : null);
        }

        return ($strike !== null && (float) $strike > $selling) ? (float) $strike : null;
    }

    // ---------------
    // Lowest price the cashier may agree to. Falls back to the selling
    // price when no minimum is configured.
    // ---------------
    public function minPrice(Product $product, ?ProductVariant $variant, string $currency = 'KES'): float
    {
        if ($currency === 'UGX') {
            $min = $variant?->min_price_ugx
                ?? $product->min_price_ugx
                ?? ($this->hasExchangeRate()
                    ? $this->convertKesToUgx((float) ($variant?->min_price ?? $product->min_price ?? 0))
                    : null);
        } else {
            $min = $variant?->min_price ?? $product->min_price;
        }

        return ($min !== null && (float) $min > 0)
            ? (float) $min
            : $this->sellingPrice($product, $variant, $currency);
    }

    // ---------------
    // Cost price. Callers must have checked view_cost_price already;
    // this method does not enforce permissions.
    // ---------------
    public function costPrice(Product $product, ?ProductVariant $variant, string $currency = 'KES'): ?float
    {
        if ($currency === 'UGX') {
            $cost = $variant?->cost_price_ugx
                ?? $product->cost_price_ugx
                ?? ($this->hasExchangeRate()
                    ? $this->convertKesToUgx((float) ($variant?->cost_price ?? $product->cost_price ?? 0))
                    : null);
        } else {
            $cost = $variant?->cost_price ?? $product->cost_price;
        }

        return $cost !== null ? (float) $cost : null;
    }

    // ---------------
    // Active flash-sale discount for a channel. 0 when none applies.
    // ---------------
    public function flashSaleDiscount(Product $product, string $channel = 'pos'): float
    {
        $flash = $product->flashSale;

        if (! $flash || $flash->status !== 'active') {
            return 0.0;
        }

        if (! now()->between($flash->start_time, $flash->end_time)) {
            return 0.0;
        }

        if (! in_array($flash->channel, [$channel, 'both'], true)) {
            return 0.0;
        }

        return (float) $flash->discount_percentage;
    }

    // ---------------
    // Final unit price: selling price, flash-sale applied, floored at
    // min_price.
    // ---------------
    public function unitPrice(Product $product, ?ProductVariant $variant, string $currency = 'KES', string $channel = 'pos'): float
    {
        $selling  = $this->sellingPrice($product, $variant, $currency);
        $discount = $this->flashSaleDiscount($product, $channel);

        if ($discount <= 0) {
            return $selling;
        }

        $discounted = $selling * (1 - ($discount / 100));
        $floor      = $this->minPrice($product, $variant, $currency);

        return round(max($discounted, $floor), 2);
    }

    // ---------------
    // Is the agreed price acceptable?
    // ---------------
    public function meetsMinPrice(Product $product, ?ProductVariant $variant, float $price, string $currency = 'KES'): bool
    {
        return $price + 0.001 >= $this->minPrice($product, $variant, $currency);
    }

    // ---------------
    // KES -> UGX at the stored rate. Returns 0 when no rate is set so
    // a missing UGX column shows 0 rather than failing.
    // ---------------
    public function convertKesToUgx(float $kes): float
    {
        if (! $this->hasExchangeRate()) {
            return 0.0;
        }

        return round($kes * $this->exchangeRate(), 2);
    }
}