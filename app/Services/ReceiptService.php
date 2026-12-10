<?php

/* -------------------
   Builds printable receipts for POS sales. Receipt numbers are per
   store in the format {STORE_CODE}-{YYYYMMDD}-{SEQ4}, e.g.
   NRB-20261001-0042. The sequence resets each day and is scoped to
   the store.
------------------- */

namespace App\Services;

use App\Models\Core\Setting;
use App\Models\Manage\Ecommerce\Order;
use App\Models\Store\Store;
use Illuminate\Support\Facades\DB;

class ReceiptService
{
    // ---------------
    // Next receipt number for a store. Sequence is per store, per day.
    // ---------------
    public function nextReceiptNumber(Store $store, ?string $date = null): string
    {
        $date   = $date ?? now()->format('Ymd');
        $prefix = $store->code . '-' . $date . '-';

        $last = DB::table('su_orders')
            ->where('store_id', $store->id)
            ->where('receipt_number', 'like', $prefix . '%')
            ->orderByDesc('receipt_number')
            ->value('receipt_number');

        $seq = 1;
        if ($last) {
            $tail = substr($last, strlen($prefix));
            if (ctype_digit($tail)) {
                $seq = (int) $tail + 1;
            }
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    // ---------------
    // Receipt settings. Store-level values take priority over the
    // global su_settings row.
    // ---------------
    public function settingsFor(Store $store): array
    {
        return [
            'footer'      => $store->receipt_footer ?: (Setting::get('receipt_footer', '') ?? ''),
            'show_logo'   => (Setting::get('receipt_show_logo', '1') ?? '1') === '1',
            'kra_pin'     => $store->kra_pin ?: (Setting::get('kra_pin', '') ?? ''),
            'paper_width' => (int) (Setting::get('receipt_paper_width', '80') ?? 80),
        ];
    }

    // ---------------
    // Render a receipt as HTML. Loads items, payments, store and
    // cashier so the view has everything it needs.
    // ---------------
    public function render(Order $order): string
    {
        $order->loadMissing(['items.product', 'items.variant', 'paymentTransactions.method']);

        $store = Store::findOrFail($order->store_id);

        return view('pos.receipts.show', [
            'order'    => $order,
            'store'    => $store,
            'settings' => $this->settingsFor($store),
        ])->render();
    }
}