<?php

namespace App\Services;

use App\Models\Store\Attendance;
use App\Models\Store\Store;
use App\Models\User;
use Illuminate\Support\Carbon;
use RuntimeException;

// ---------------
// AttendanceService - clock in / clock out. Enforces one open shift
// per user at a time; a shift is bound to a specific store so register
// sessions can validate that the holder is on duty.
// ---------------
class AttendanceService
{
    public function openFor(User $user, ?Store $store = null): ?Attendance
    {
        $q = Attendance::query()->open()->forUser($user->id);

        if ($store) {
            $q->forStore($store->id);
        }

        return $q->latest('clock_in_at')->first();
    }

    public function anyOpenFor(User $user): ?Attendance
    {
        return Attendance::query()
            ->open()
            ->forUser($user->id)
            ->latest('clock_in_at')
            ->first();
    }

    // ---------------
    // Clock in at a store. Blocks when the user already has any open
    // shift elsewhere - one row open per user is the schema rule.
    // ---------------
    public function clockIn(User $user, Store $store, ?string $notes = null): Attendance
    {
        if ($this->anyOpenFor($user)) {
            throw new RuntimeException('You already have an open shift. Clock out first.');
        }

        return Attendance::create([
            'user_id'      => $user->id,
            'store_id'     => $store->id,
            'clock_in_at'  => Carbon::now(),
            'status'       => Attendance::STATUS_OPEN,
            'notes'        => $notes,
        ]);
    }

    // ---------------
    // Clock out of the current open shift. Optionally bound to a store
    // so a manager cannot accidentally close the wrong row.
    // ---------------
    public function clockOut(User $user, ?Store $store = null, ?string $notes = null): Attendance
    {
        $open = $this->openFor($user, $store);

        if (! $open) {
            throw new RuntimeException('You are not clocked in.');
        }

        $open->update([
            'clock_out_at' => Carbon::now(),
            'status'       => Attendance::STATUS_CLOSED,
            'notes'        => $notes ? trim(($open->notes ?? '') . "\n" . $notes) : $open->notes,
        ]);

        return $open->refresh();
    }
}