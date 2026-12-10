<?php

/* -------------------
   Commits a POS sale: creates the order, items and payments, deducts
   store stock via StoreStockService and updates the register session.
   Runs in a single transaction so a failure at any step leaves nothing
   behind. A POS sale can split across cash and mpesa_send_money, so
   the register update handles both buckets in one pass rather than
   calling RegisterSessionService::recordSale twice.
------------------- */

namespace App\Services;

use App\Models\Manage\Ecommerce\Order;
use App\Models\Manage\Payments\PaymentMethod;
use App\Models\Manage\Products\Product;
use App\Models\Store\RegisterSession;
use App\Models\Store\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosOrderService
{
    public function __construct(
        private StoreStockService $stock,
        private PricingService $pricing,
        private ReceiptService $receipts,
    ) {
    }

    // ---------------
    // Commit a sale. Payload:
    //   store            -> Store
    //   cashier          -> User
    //   register_session -> RegisterSession (must be open)
    //   items[]          -> [product_id, variant_id?, quantity, unit_price,
    //                        discount_amount?, discount_reason?]
    //   payments[]       -> [method, amount, transaction_code?, payer_phone?]
    //   discount_amount? / discount_type?
    //   customer_name? / amount_tendered? / change_given? / notes?
    // ---------------
    public function commit(array $payload): Order
    {
        $store    = $payload['store'];
        $cashier  = $payload['cashier'];
        $session  = $payload['register_session'];
        $currency = $store->resolveCurrency();
        $items    = $payload['items'] ?? [];
        $payments = $payload['payments'] ?? [];

        if (empty($items)) {
            throw ValidationException::withMessages(['items' => 'A sale must have at least one item.']);
        }

        if (empty($payments)) {
            throw ValidationException::withMessages(['payments' => 'A sale must have at least one payment.']);
        }

        return DB::transaction(function () use ($store, $cashier, $session, $currency, $items, $payments, $payload) {
            $session = RegisterSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            $totals = $this->calculateTotals($items, $payload);

            $order = Order::create([
                'order_code'          => $this->generateOrderCode(),
                'channel'             => 'pos',
                'status'              => 'completed',
                'payment_status'      => 'paid',
                'stock_deducted'      => 1,
                'currency'            => $currency,
                'subtotal'            => $totals['subtotal'],
                'discount'            => $totals['discount'],
                'discount_type'       => $payload['discount_type'] ?? ($totals['discount'] > 0 ? 'cart' : 'none'),
                'total'               => $totals['total'],
                'store_id'            => $store->id,
                'fulfilment_store_id' => $store->id,
                'register_session_id' => $session->id,
                'cashier_id'          => $cashier->id,
                'customer_name'       => $payload['customer_name'] ?? null,
                'delivery_country'    => $store->country,
                'shipping_status'     => 'not_applicable',
                'exchange_rate'       => $currency === 'UGX' ? $this->pricing->exchangeRate() : null,
                'receipt_number'      => $this->receipts->nextReceiptNumber($store),
                'amount_tendered'     => $payload['amount_tendered'] ?? null,
                'change_given'        => $payload['change_given'] ?? null,
                'notes'               => $payload['notes'] ?? null,
            ]);

            // ---------------
            // Items + POS stock deduction
            // ---------------
            // Only admin / super admin may sell below the lowest negotiable price.
            $canOverrideMin = $cashier->isSuperAdmin() || $cashier->hasRole('admin');

            foreach ($items as $line) {
                $product = Product::with('variants')->findOrFail($line['product_id']);
                $variant = ! empty($line['variant_id'])
                    ? $product->variants->firstWhere('id', (int) $line['variant_id'])
                    : null;

                $qty          = (int) $line['quantity'];
                $unitPrice    = (float) $line['unit_price'];
                $lineDiscount = (float) ($line['discount_amount'] ?? 0);

                if (! $this->pricing->meetsMinPrice($product, $variant, $unitPrice, $currency)) {
                    if (! $canOverrideMin) {
                        throw ValidationException::withMessages([
                            'items' => "Price for {$product->name} is below the minimum allowed.",
                        ]);
                    }

                    // Audit trail for the override (no schema change needed).
                    \Illuminate\Support\Facades\Log::info('POS minimum price overridden', [
                        'order_id'   => $order->id,
                        'store_id'   => $store->id,
                        'user_id'    => $cashier->id,
                        'product_id' => $product->id,
                        'variant_id' => $variant?->id,
                        'unit_price' => $unitPrice,
                        'min_price'  => $this->pricing->minPrice($product, $variant, $currency),
                    ]);
                }

                DB::table('su_order_items')->insert([
                    'order_id'           => $order->id,
                    'product_id'         => $product->id,
                    'variant_id'         => $variant?->id,
                    'product_name'       => $product->name,
                    'variant_label'      => $variant?->variant_code,
                    'quantity'           => $qty,
                    'price'              => $unitPrice,
                    'store_id'           => $store->id,
                    'cost_price_at_sale' => $this->pricing->costPrice($product, $variant, $currency),
                    'list_price'         => $this->pricing->sellingPrice($product, $variant, $currency),
                    'strike_price'       => $this->pricing->strikePrice($product, $variant, $currency),
                    'discount_amount'    => $lineDiscount,
                    'discount_reason'    => $line['discount_reason'] ?? null,
                    'created_at'         => now(),
                ]);

                $this->stock->apply(
                    (int) $store->id,
                    (int) $product->id,
                    $variant?->id,
                    -$qty,
                    'pos_sale',
                    'order',
                    (int) $order->id,
                    'POS sale ' . $order->receipt_number,
                    (int) $cashier->id
                );
            }

            // ---------------
            // Payments + register session update
            // ---------------
            $expectedCash  = (float) $session->expected_cash;
            $expectedMpesa = (float) $session->expected_mpesa;

            foreach ($payments as $payment) {
                $method = $this->resolvePaymentMethod($payment['method'] ?? 'cash');

                DB::table('su_payments')->insert([
                    'order_id'            => $order->id,
                    'user_id'             => null,
                    'store_id'            => $store->id,
                    'register_session_id' => $session->id,
                    'received_by'         => $cashier->id,
                    'amount'              => $payment['amount'],
                    'method_id'           => $method->id,
                    'status'              => 'successful',
                    'reference'           => $payment['reference'] ?? null,
                    'payer_phone'         => $payment['payer_phone'] ?? null,
                    'transaction_code'    => $payment['transaction_code'] ?? null,
                    'paid_at'             => now(),
                    'created_at'          => now(),
                ]);

                if ($method->slug === 'cash') {
                    $expectedCash += (float) $payment['amount'];
                } elseif ($method->slug === 'mpesa_send_money') {
                    $expectedMpesa += (float) $payment['amount'];
                }
            }

            $session->update([
                'expected_cash'  => $expectedCash,
                'expected_mpesa' => $expectedMpesa,
                'sales_count'    => $session->sales_count + 1,
                'sales_total'    => (float) $session->sales_total + (float) $totals['total'],
                'first_order_id' => $session->first_order_id ?? $order->id,
                'last_order_id'  => $order->id,
            ]);

            return $order->refresh();
        });
    }

    // ---------------
    // Subtotal, cart discount, total. Item-level discounts are stored
    // on the line and already reflected in the supplied unit_price.
    // ---------------
    private function calculateTotals(array $items, array $payload): array
    {
        $subtotal = 0.0;
        foreach ($items as $line) {
            $subtotal += ((float) $line['unit_price'] * (int) $line['quantity']);
        }

        $discount = (float) ($payload['discount_amount'] ?? 0);
        $total    = max($subtotal - $discount, 0);

        return [
            'subtotal' => round($subtotal, 2),
            'discount' => round($discount, 2),
            'total'    => round($total, 2),
        ];
    }

    // ---------------
    // Resolve a payment method slug to its model.
    // ---------------
    private function resolvePaymentMethod(string $slug): PaymentMethod
    {
        $method = PaymentMethod::where('slug', $slug)->where('is_active', 1)->first();

        if (! $method) {
            throw ValidationException::withMessages(['payments' => "Payment method '{$slug}' is not available."]);
        }

        return $method;
    }

    // ---------------
    // POS-prefixed order code so till sales are distinguishable from
    // online orders in reports.
    // ---------------
    private function generateOrderCode(): string
    {
        $last   = DB::table('su_orders')
            ->where('order_code', 'like', 'POS%')
            ->orderByDesc('id')
            ->value('order_code');
        $suffix = $last ? substr($last, 3) : null;
        $next   = ($suffix && ctype_digit($suffix)) ? ((int) $suffix + 1) : 111000;

        return 'POS' . str_pad($next, 8, '0', STR_PAD_LEFT);
    }
}


