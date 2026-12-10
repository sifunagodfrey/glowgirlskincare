<?php

/* -------------------
   Per-store stock service. Every stock change at a store goes through
   apply(): it locks the su_store_stock row, blocks negative stock,
   writes the su_stock_movements ledger row and refreshes the cached
   totals on su_products / su_product_variants (online-flagged stores
   only). The legacy StockService (global online-order stock) is not
   touched by this class.
------------------- */

namespace App\Services;

use App\Models\Store\StockAdjustment;
use App\Models\Store\StockMovement;
use App\Models\Manage\Products\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StoreStockService
{
    // ---------------
    // Change stock for one product/variant at one store. Positive
    // $change adds stock, negative removes it. Runs in its own
    // transaction (nests safely inside a caller's transaction).
    //
    // $refreshCache — set false when the caller is deliberately
    // preserving the product's current stock_quantity as the "master
    // pool". Used by the store allocation flow, where we want
    // su_products.stock_quantity to stay at its entered value while
    // portions of it are distributed to stores.
    // ---------------
    public function apply(
        int $storeId,
        int $productId,
        ?int $variantId,
        int $change,
        string $type,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $reason = null,
        ?int $userId = null,
        bool $allowNegative = false,
        bool $refreshCache = true
    ): StockMovement {
        $variantKey = $variantId ?: 0;

        return DB::transaction(function () use (
            $storeId, $productId, $variantId, $variantKey, $change, $type,
            $referenceType, $referenceId, $reason, $userId, $allowNegative, $refreshCache
        ) {
            $where = ['store_id' => $storeId, 'product_id' => $productId, 'variant_id' => $variantKey];

            $row = DB::table('su_store_stock')->where($where)->lockForUpdate()->first();

            if (! $row) {
                $threshold = Product::whereKey($productId)->value('low_stock_threshold') ?? 5;

                DB::table('su_store_stock')->insertOrIgnore($where + [
                    'quantity'          => 0,
                    'reserved_quantity' => 0,
                    'reorder_level'     => (int) $threshold,
                    'updated_at'        => now(),
                ]);

                $row = DB::table('su_store_stock')->where($where)->lockForUpdate()->first();
            }

            $before = (int) $row->quantity;
            $after  = $before + $change;

            if ($after < 0 && ! $allowNegative) {
                throw ValidationException::withMessages([
                    'quantity_change' => "Not enough stock: this store has {$before}, the change needs " . abs($change) . '.',
                ]);
            }

            DB::table('su_store_stock')->where($where)->update([
                'quantity'   => $after,
                'updated_at' => now(),
            ]);

            $movement = StockMovement::create([
                'store_id'        => $storeId,
                'agent_id'        => null,
                'product_id'      => $productId,
                'variant_id'      => $variantId ?: null,
                'type'            => $type,
                'quantity_change' => $change,
                'quantity_before' => $before,
                'quantity_after'  => $after,
                'reference_type'  => $referenceType,
                'reference_id'    => $referenceId,
                'reason'          => $reason,
                'user_id'         => $userId,
            ]);

            if ($refreshCache) {
                $this->refreshCachedTotals($productId, $variantId);
            }

            return $movement;
        });
    }

    // ---------------
    // Cached totals on the product/variant = sum across active stores
    // flagged counts_toward_online. Not the source of truth.
    // ---------------
    public function refreshCachedTotals(int $productId, ?int $variantId = null): void
    {
        $base = fn () => DB::table('su_store_stock as ss')
            ->join('su_stores as s', 's.id', '=', 'ss.store_id')
            ->where('s.counts_toward_online', 1)
            ->where('s.status', 'active');

        DB::table('su_products')->where('id', $productId)->update([
            'stock_quantity' => (int) $base()->where('ss.product_id', $productId)->sum('ss.quantity'),
        ]);

        if ($variantId) {
            DB::table('su_product_variants')->where('id', $variantId)->update([
                'stock_quantity' => (int) $base()->where('ss.variant_id', $variantId)->sum('ss.quantity'),
            ]);
        }
    }

    // ---------------
    // Record an adjustment request. When the actor may approve
    // ($autoApprove) it is approved and applied straight away,
    // otherwise it waits as pending (approved_by NULL).
    // ---------------
    public function createAdjustment(array $data, User $actor, bool $autoApprove): StockAdjustment
    {
        return DB::transaction(function () use ($data, $actor, $autoApprove) {
            $adjustment = StockAdjustment::create([
                'store_id'        => $data['store_id'],
                'product_id'      => $data['product_id'],
                'variant_id'      => $data['variant_id'] ?? null,
                'quantity_change' => (int) $data['quantity_change'],
                'reason'          => $data['reason'],
                'notes'           => $data['notes'] ?? null,
                'user_id'         => $actor->id,
            ]);

            if ($autoApprove) {
                $this->approveAdjustment($adjustment, $actor, true);
            }

            return $adjustment->refresh();
        });
    }

    // ---------------
    // Approve a pending adjustment and apply it to stock. Nobody but
    // admin / super_admin may approve their own request.
    // ---------------
    public function approveAdjustment(StockAdjustment $adjustment, User $approver, bool $skipSelfCheck = false): void
    {
        DB::transaction(function () use ($adjustment, $approver, $skipSelfCheck) {
            $locked = StockAdjustment::whereKey($adjustment->id)->lockForUpdate()->firstOrFail();

            if ($locked->approved_by) {
                throw ValidationException::withMessages(['adjustment' => 'This adjustment is already approved.']);
            }

            $isOwner = $approver->isSuperAdmin() || $approver->hasRole('admin');

            if (! $skipSelfCheck && ! $isOwner && (int) $locked->user_id === (int) $approver->id) {
                throw ValidationException::withMessages(['adjustment' => 'You cannot approve your own adjustment.']);
            }

            $reason = ucfirst($locked->reason) . ($locked->notes ? ': ' . $locked->notes : '');

            $this->apply(
                (int) $locked->store_id,
                (int) $locked->product_id,
                $locked->variant_id ? (int) $locked->variant_id : null,
                (int) $locked->quantity_change,
                'adjustment',
                'stock_adjustment',
                (int) $locked->id,
                $reason,
                (int) $locked->user_id
            );

            $locked->update(['approved_by' => $approver->id]);
        });
    }
}

