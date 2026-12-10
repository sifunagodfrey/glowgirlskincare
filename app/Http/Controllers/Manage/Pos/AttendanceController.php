<?php

/* -------------------
   Cross-store attendance read. Read-only; clock-in and clock-out
   happen in the Store portal.
------------------- */

namespace App\Http\Controllers\Manage\Pos;

use App\Http\Controllers\Controller;
use App\Models\Store\Attendance;
use App\Models\Store\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    // ---------------
    // List attendance with filters.
    // ---------------
    public function index(Request $request): View
    {
        $records = Attendance::with(['user:id,first_name,last_name', 'store:id,name'])
            ->when($request->store_id, fn ($q) => $q->where('store_id', $request->store_id))
            ->when($request->user_id, fn ($q) => $q->where('user_id', $request->user_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->date_from, fn ($q) => $q->whereDate('clock_in_at', '>=', $request->date_from))
            ->when($request->date_to, fn ($q) => $q->whereDate('clock_in_at', '<=', $request->date_to))
            ->latest('clock_in_at')
            ->paginate(30)
            ->withQueryString();

        $stores = Store::orderBy('name')->get(['id', 'name']);

        return view('manage.pos.attendance.index', compact('records', 'stores'));
    }
}