<?php

namespace App\Models\Manage\Pos;

use Illuminate\Database\Eloquent\Model;

/**
 * PosLog
 *
 * Table: isk_pos_logs
 *
 * Key columns:
 *   vendor_id, session_id, user_id, device_id
 *   action_type (enum — see DB schema)
 *   reference_id, reference_type
 *   description, metadata (JSON), ip_address
 *   created_at (no updated_at — immutable log)
 *
 * Exact action_type values from DB:
 *   session_open, session_close, login, logout, sale, refund,
 *   discount_applied, receipt_print, product_create, product_update,
 *   product_sync, barcode_scan, stock_update, offline_sync,
 *   subscription_check
 */
class PosLog extends Model
{
    protected $table      = 'isk_pos_logs';
    protected $primaryKey = 'id';

    // Log table is append-only — no updated_at
    public $timestamps = false;

    protected $casts = [
        'created_at' => 'datetime',
        'metadata'   => 'array',
    ];

    // ── Badge helper — called from Blade as PosLog::actionBadge($type) ─────────

    /**
     * Tailwind classes for the action type badge in the activity log.
     * Matches the exact enum values in isk_pos_logs.action_type.
     */
    public static function actionBadge(string $actionType): string
    {
        return match ($actionType) {
            // Session lifecycle — blue
            'session_open',  'session_close'  => 'bg-blue-100 text-blue-700',

            // Sales & payments — green
            'sale'                            => 'bg-emerald-100 text-emerald-700',
            'refund'                          => 'bg-red-100 text-red-700',
            'discount_applied'                => 'bg-teal-100 text-teal-700',

            // Receipt
            'receipt_print'                   => 'bg-gray-100 text-gray-600',

            // Product & stock — violet
            'product_create', 'product_update',
            'product_sync',   'stock_update'  => 'bg-violet-100 text-violet-700',

            // Device actions
            'barcode_scan'                    => 'bg-indigo-100 text-indigo-700',

            // Auth
            'login',  'logout'                => 'bg-gray-100 text-gray-500',

            // Sync & subscription
            'offline_sync'                    => 'bg-amber-100 text-amber-700',
            'subscription_check'              => 'bg-sky-100 text-sky-700',

            default                           => 'bg-gray-100 text-gray-400',
        };
    }

    /**
     * Human-readable action label (used in filter dropdowns).
     */
    public static function actionLabel(string $actionType): string
    {
        return ucwords(str_replace('_', ' ', $actionType));
    }
}
