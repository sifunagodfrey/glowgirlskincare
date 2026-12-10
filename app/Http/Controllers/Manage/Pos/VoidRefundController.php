<?php

/* -------------------
   Approve or reject void and refund requests raised at the till. On
   approval: stock is restored through StoreStockService, the register
   session's expected_cash is corrected, and the order status flips to
   voided or refunded. The order row itself is never deleted.
------------------- */

namespace App\Http\Controllers\Manage\Pos;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\AuthorizesStoreActions;
use App\Models\Manage\Ecommerce\Order;
use App\Models\Manage\Ecommerce\OrderStatusHistory;
use App\Models\Store\RegisterSession;
use App\Services\RegisterSessionService;
use App\Services\StoreStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VoidRefundController extends Controller
{
    use AuthorizesStoreActions;

    public function __construct(
        private StoreStockService $stock,
        private RegisterSessionService $registers,
    ) {
    }

    // ---------------
    // Pending and recent requests across every store.
    // ---------------
    public function index(Request $request): View
    {
        $orders = Order::with(['store:id,name', 'cashier:id,first_name,last_name'])
            ->whereIn('channel', ['pos', 'agent'])
            ->whereNotNull('requested_at')
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->store_id, fn ($q) => $q->where('store_id', $request->store_id))
            ->when($request->boolean('pending_only'), fn ($q) => $q->whereNull('approved_by'))
            ->latest('requested_at')
            ->paginate(25)
            ->withQueryString();

        return view('manage.pos.void-refund.index', compact('orders'));
    }

    // ---------------
    // Approve a request: restore stock, reverse register cash, flip
    // status.
    // ---------------
    public function approve(Request $request, string $id): RedirectResponse
    {
        $order = Order::with('items')->findOrFail($id);

        if ($order->approved_by) {
            return back()->withErrors(['order' => 'This request has already been decided.']);
        }

        if (! $order->requested_at) {
            return back()->withErrors(['order' => 'This order has no pending request.']);
        }

        $this->authorizeStore('approve_void_refund', $order->store_id);

        $newStatus = $order->void_reason ? 'voided' : 'refunded';

        DB::transaction(function () use ($order, $newStatus, $request) {
            foreach ($order->items as $line) {
                if (! $line->product_id) {
                    continue;
                }

                $this->stock->apply(
                    (int) $order->store_id,
                    (int) $line->product_id,
                    $line->variant_id ? (int) $line->variant_id : null,
                    (int) $line->quantity,
                    'online_cancel',
                    'order',
                    (int) $order->id,
                    'Void / refund of POS sale ' . $order->receipt_number,
                    (int) $request->user()->id
                );
            }

            if ($order->register_session_id) {
                $session = RegisterSession::find($order->register_session_id);
                if ($session) {
                    $this->registers->reverseSale($session, (float) $order->total, 'cash');
                }
            }

            $order->update([
                'status'      => $newStatus,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            OrderStatusHistory::record(
                $order->id,
                'status:' . $newStatus,
                'Approved by manager: ' . ($order->void_reason ?: $order->refund_reason),
                $request->user()->id
            );
        });

        return back()->with('success', "Sale {$newStatus} and stock restored.");
    }

    // ---------------
    // Reject a request: clear the request flags without changing
    // anything else.
    // ---------------
    public function reject(Request $request, string $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        if ($order->approved_by) {
            return back()->withErrors(['order' => 'This request has already been decided.']);
        }

        $this->authorizeStore('approve_void_refund', $order->store_id);

        $order->update([
            'void_reason'   => null,
            'refund_reason' => null,
            'requested_by'  => null,
            'requested_at'  => null,
            'approved_by'   => $request->user()->id,
            'approved_at'   => now(),
        ]);

        OrderStatusHistory::record(
            $order->id,
            'status:' . $order->status,
            'Void / refund request rejected by manager',
            $request->user()->id
        );

        return back()->with('success', 'Request rejected.');
    }
}