<?php

namespace App\Http\Controllers\Manage\Payments;

use App\Http\Controllers\Controller;
use App\Models\Payment\PaymentTransaction;
use Illuminate\Support\Facades\DB;

class TransactionsController extends Controller
{
    // ---------------
    // Paginated view over order payments recorded in su_payments.
    // su_payments rows with order_id = 0 are excluded - those are ghost records
    // created by the Mpesa callback for unrelated STK pushes.
    // ---------------
    public function index()
    {
        // ---------------
        // Source 1: standard e-commerce order payments
        // ---------------
        $standardSql = "
            SELECT
                'order'                                                                     AS source,
                'Order Payment'                                                             AS type_label,
                p.id                                                                        AS transaction_id,
                m.slug                                                                      AS method_slug,
                COALESCE(p.reference, CONCAT('PMT-', p.id))                                AS reference,
                COALESCE(o.order_code, '')                                                  AS order_ref,
                TRIM(CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,'')))     AS user_name,
                COALESCE(u.email, '')                                                       AS user_email,
                p.amount,
                COALESCE(m.name, 'Unknown')                                                 AS method_name,
                CASE p.status
                    WHEN 'successful' THEN 'paid'
                    ELSE p.status
                END                                                                         AS status_normalized,
                p.created_at
            FROM su_payments p
            LEFT JOIN su_users u           ON p.user_id   = u.id
            LEFT JOIN su_payment_methods m ON p.method_id = m.id
            LEFT JOIN su_orders o          ON p.order_id  = o.id
            WHERE p.order_id > 0
        ";

        // ---------------
        // Paginate the result set
        // ---------------
        $transactions = DB::table(DB::raw("({$standardSql}) as all_transactions"))
            ->orderByDesc('created_at')
            ->paginate(25);

        return view('manage.payments.transactions.index', compact('transactions'));
    }

    // ---------------
    // Detail view - scoped to su_payments which has the richest linked data
    // ---------------
    public function show(int $id)
    {
        $transaction = PaymentTransaction::with(['user', 'order', 'method', 'logs'])
            ->findOrFail($id);

        return view('manage.payments.transactions.show', compact('transaction'));
    }


    // ---------------
    // Manually confirm an M-Pesa Till payment after checking the receipt in the Safaricom statement.
    // ---------------
    public function confirmManualTill(int $id)
    {
        $transaction = PaymentTransaction::with(['order', 'method'])->findOrFail($id);

        if ($transaction->method?->slug !== 'mpesa_till') {
            return back()->with('error', 'Only manual M-Pesa Till transactions can be confirmed here.');
        }

        if ($transaction->status !== 'pending') {
            return back()->with('error', 'This transaction is no longer pending.');
        }

        if (! $transaction->order) {
            return back()->with('error', 'The order linked to this transaction could not be found.');
        }

        DB::transaction(function () use ($transaction) {
            $order = $transaction->order;
            $wasNotPaid = $order->payment_status !== 'paid';

            $transaction->update([
                'status'  => 'successful',
                'paid_at' => now(),
            ]);

            $order->update([
                'payment_status' => 'paid',
                'status'         => 'processing',
            ]);

            if ($wasNotPaid) {
                app(\App\Services\StockService::class)->deductForOrder($order);
                \App\Models\Manage\Ecommerce\OrderStatusHistory::record(
                    $order->id,
                    'payment_status:paid',
                    'M-Pesa Till payment manually verified by admin'
                );
            }
        });

        return redirect()->route('manage.payments.transactions.index')
            ->with('success', 'M-Pesa Till payment confirmed and order updated.');
    }
}
