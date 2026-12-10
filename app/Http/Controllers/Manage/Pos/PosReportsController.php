<?php

/* -------------------
   Reports hub for POS activity: totals, sales by store and cashier,
   and a register cash-variance summary. Individual report pages and
   exports come later.
------------------- */

namespace App\Http\Controllers\Manage\Pos;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PosReportsController extends Controller
{
    // ---------------
    // Summary dashboard.
    // ---------------
    public function index(Request $request): View
    {
        $start = $request->input('start_date', now()->startOfMonth()->toDateString());
        $end   = $request->input('end_date', now()->toDateString());
        $range = [$start . ' 00:00:00', $end . ' 23:59:59'];

        $byStore = DB::table('su_orders as o')
            ->join('su_stores as s', 's.id', '=', 'o.store_id')
            ->where('o.channel', 'pos')
            ->whereBetween('o.created_at', $range)
            ->groupBy('s.id', 's.name', 's.currency')
            ->selectRaw('s.id, s.name, s.currency, COUNT(*) as sales, SUM(o.total) as revenue')
            ->orderByDesc('revenue')
            ->get();

        $byCashier = DB::table('su_orders as o')
            ->join('su_users as u', 'u.id', '=', 'o.cashier_id')
            ->where('o.channel', 'pos')
            ->whereBetween('o.created_at', $range)
            ->groupBy('u.id', 'u.first_name', 'u.last_name')
            ->selectRaw('u.id, u.first_name, u.last_name, COUNT(*) as sales, SUM(o.total) as revenue')
            ->orderByDesc('revenue')
            ->limit(20)
            ->get();

        $varianceSummary = DB::table('su_register_sessions')
            ->where('status', 'closed')
            ->whereBetween('opened_at', $range)
            ->selectRaw('COUNT(*) as sessions, SUM(CASE WHEN cash_variance != 0 THEN 1 ELSE 0 END) as mismatched, SUM(ABS(cash_variance)) as total_variance')
            ->first();

        $totals = DB::table('su_orders')
            ->where('channel', 'pos')
            ->whereBetween('created_at', $range)
            ->selectRaw('COUNT(*) as sales, SUM(total) as revenue')
            ->first();

        return view('manage.pos.reports.pos', compact(
            'start', 'end', 'totals',
            'byStore', 'byCashier', 'varianceSummary'
        ));
    }
}