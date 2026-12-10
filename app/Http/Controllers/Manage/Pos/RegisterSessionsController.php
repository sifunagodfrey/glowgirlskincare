<?php

/* -------------------
   Cross-store register sessions with variance visibility. Read-only;
   opening and closing happens at the till.
------------------- */

namespace App\Http\Controllers\Manage\Pos;

use App\Http\Controllers\Controller;
use App\Models\Store\RegisterSession;
use App\Models\Store\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegisterSessionsController extends Controller
{
    // ---------------
    // List sessions with filters.
    // ---------------
    public function index(Request $request): View
    {
        $sessions = RegisterSession::with([
                'register:id,name',
                'store:id,name',
                'user:id,first_name,last_name',
                'closedBy:id,first_name,last_name',
            ])
            ->when($request->store_id, fn ($q) => $q->where('store_id', $request->store_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->boolean('variance_only'), fn ($q) => $q->where('cash_variance', '!=', 0))
            ->when($request->date_from, fn ($q) => $q->whereDate('opened_at', '>=', $request->date_from))
            ->when($request->date_to, fn ($q) => $q->whereDate('opened_at', '<=', $request->date_to))
            ->latest('opened_at')
            ->paginate(25)
            ->withQueryString();

        $stores = Store::orderBy('name')->get(['id', 'name']);

        return view('manage.pos.register-sessions.index', compact('sessions', 'stores'));
    }
}