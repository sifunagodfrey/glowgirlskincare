<?php

namespace App\Services;

use App\Models\Store\Attendance;
use App\Models\Store\Register;
use App\Models\Store\RegisterSession;
use App\Models\Store\Store;
use App\Models\Manage\Ecommerce\Order;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

// ---------------
// RegisterSessionService - open and close till sessions, and derive
// the cash and M-Pesa totals a session is expected to contain.
//
// Expected cash = opening_float + sum of cash payments for orders
// booked to this session. Expected M-Pesa is informational only; close
// only compares declared cash against expected cash.
//
// The payments side is resolved via the order relation once Phase 2
// (PosOrderService) is in place; until then the sums safely return 0.
// ---------------
class RegisterSessionService
{
    public function __construct(
        protected AttendanceService $attendance,
    ) {}

    // ---------------
    // Open a new session. Preconditions:
    //   - holder has an open attendance at the same store
    //   - holder has no other open session
    //   - the register itself has no open session
    // ---------------
    public function open(
        Store $store,
        Register $register,
        User $user,
        float $openingFloat,
        ?string $notes = null
    ): RegisterSession {
        if ((int) $register->store_id !== (int) $store->id) {
            throw new RuntimeException('That register does not belong to this store.');
        }

        $shift = $this->attendance->openFor($user, $store);
        if (! $shift) {
            throw new RuntimeException('Clock in at this store before opening a register.');
        }

        $existingForUser = RegisterSession::query()
            ->open()
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->exists();

        if ($existingForUser) {
            throw new RuntimeException('You already have an open register session.');
        }

        $existingForRegister = RegisterSession::query()
            ->open()
            ->forRegister($register->id)
            ->exists();

        if ($existingForRegister) {
            throw new RuntimeException('That register is already open.');
        }

        return DB::transaction(function () use ($store, $register, $user, $openingFloat, $notes) {
            return RegisterSession::create([
                'register_id'   => $register->id,
                'store_id'      => $store->id,
                'user_id'       => $user->id,
                'agent_id'      => null,
                'opened_at'     => Carbon::now(),
                'opening_float' => round($openingFloat, 2),
                'status'        => RegisterSession::STATUS_OPEN,
                'notes'         => $notes,
            ]);
        });
    }

    // ---------------
    // Close a session. Any staff member may close their own; a manager
    // or admin closes others'. Variance is written on the row for the
    // dashboard to surface.
    // ---------------
    public function close(
        RegisterSession $session,
        User $closer,
        float $declaredCash,
        ?string $notes = null
    ): RegisterSession {
        if (! $session->isOpen()) {
            throw new RuntimeException('That session is already closed.');
        }

        $isOwner = (int) $session->user_id === (int) $closer->id;
        $canCloseOthers = $closer->hasAnyPermission([
            'manage_attendance',
            'view_pos_reports',
            'approve_void_refund',
        ]);

        if (! $isOwner && ! $canCloseOthers) {
            throw new RuntimeException('You cannot close another user\'s session.');
        }

        $expected = $this->expectedCash($session);

        return DB::transaction(function () use ($session, $closer, $declaredCash, $notes, $expected) {
            $session->update([
                'declared_cash' => round($declaredCash, 2),
                'cash_variance' => round($declaredCash - $expected, 2),
                'closed_at'     => Carbon::now(),
                'closed_by'     => $closer->id,
                'status'        => RegisterSession::STATUS_CLOSED,
                'notes'         => $notes ? trim(($session->notes ?? '') . "\n" . $notes) : $session->notes,
            ]);

            return $session->refresh();
        });
    }

    // ---------------
    // Live aggregates. Order.paymentTransactions supplies the split.
    // Phase 2 wires this to the real POS order shape; until then the
    // sums fall back to zero, which is what an empty till looks like.
    // ---------------
    public function expectedCash(RegisterSession $session): float
    {
        return (float) $session->opening_float + $this->sumPayments($session, 'cash');
    }

    public function expectedMpesa(RegisterSession $session): float
    {
        return $this->sumPayments($session, 'mpesa_send_money');
    }

    // ---------------
    // Payments booked to this session. Query is guarded so the service
    // is safe to call before PosOrderService exists.
    // ---------------
    protected function sumPayments(RegisterSession $session, string $method): float
    {
        if (! class_exists(Order::class)) {
            return 0.0;
        }

        $orders = Order::query()
            ->where('register_session_id', $session->id)
            ->where('payment_status', 'paid')
            ->get();

        $total = 0.0;
        foreach ($orders as $order) {
            foreach ($order->paymentTransactions ?? [] as $txn) {
                if (($txn->method ?? null) === $method) {
                    $total += (float) $txn->amount;
                }
            }
        }

        return round($total, 2);
    }

    // ---------------
    // Look up the currently open session for a user at a store.
    // ---------------
    public function openFor(User $user, ?Store $store = null): ?RegisterSession
    {
        $q = RegisterSession::query()->open()->forUser($user->id);
        if ($store) {
            $q->forStore($store->id);
        }
        return $q->latest('opened_at')->first();
    }
}