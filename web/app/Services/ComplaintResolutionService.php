<?php

namespace App\Services;

use App\Models\ComplaintCase;
use App\Models\StockUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ComplaintResolutionService
{
    /**
     * Build the base query for ready, unsold replacement stock units for a product.
     */
    public function baseReadyStockQuery(int $productId, ?string $vccService = null): Builder
    {
        $query = StockUnit::where('product_id', $productId)
            ->where('is_sold', false)
            ->whereNull('sold_order_id')
            ->where(function (Builder $q) {
                $q->where('stock_status', 'ready')
                    ->orWhereNull('stock_status');
            });

        if ($vccService !== null && $vccService !== '') {
            $query->where('vcc_service', $vccService);
        }

        return $query;
    }

    /**
     * Resolve the sold stock units on this order that belong to the complained product
     * (with legacy fallback to all sold units on the order if product cannot be resolved).
     */
    public function getOrderUnitsForComplaint(ComplaintCase $complaint, ?int $restrictSellerId = null): Collection
    {
        $order = $complaint->order;
        if (!$order) {
            return collect();
        }

        $targetProduct = $complaint->resolveTargetProduct();
        $query = StockUnit::with(['seller', 'product'])
            ->where('sold_order_id', $order->id)
            ->where('is_sold', true);

        if ($targetProduct) {
            $query->where('product_id', $targetProduct->id);
        }

        if ($restrictSellerId !== null) {
            $query->where('seller_id', $restrictSellerId);
        }

        return $query->orderBy('id', 'asc')->get();
    }

    /**
     * Get available replacement stock units for a complaint.
     *
     * Ownership rules:
     * - Seller view ($forAdmin = false): strictly restricted to $restrictSellerId.
     * - Admin view ($forAdmin = true):
     *   - Admin-owned product ($targetSeller === null || role === 'admin'):
     *     matches Admin stock (`seller_id IS NULL` or `seller_id = $targetSeller->id`).
     *     Falls back to any ready stock of the product if Admin stock is empty.
     *   - Seller-owned product: prioritizes that seller's stock, plus falls back
     *     to Admin/other ready stock of the same product so Admin is never falsely
     *     blocked with "Stok Kosong!" when warehouse stock exists.
     *
     * @return array{stocks: Collection, primary_source: string, seller_stock_count: int, admin_stock_count: int}
     */
    public function getAvailableReplacementStocks(
        ComplaintCase $complaint,
        bool $forAdmin = true,
        ?int $restrictSellerId = null,
        ?string $vccService = null
    ): array {
        $targetProduct = $complaint->resolveTargetProduct();
        $productId = (int) ($targetProduct?->id ?? 0);

        if ($productId <= 0) {
            return [
                'stocks' => collect(),
                'primary_source' => 'none',
                'seller_stock_count' => 0,
                'admin_stock_count' => 0,
            ];
        }

        if (!$forAdmin) {
            $sellerId = (int) ($restrictSellerId ?? 0);
            $stocks = $this->baseReadyStockQuery($productId, $vccService)
                ->with('seller')
                ->where('seller_id', $sellerId)
                ->orderBy('id', 'asc')
                ->get();

            return [
                'stocks' => $stocks,
                'primary_source' => 'seller',
                'seller_stock_count' => $stocks->count(),
                'admin_stock_count' => 0,
            ];
        }

        $targetSeller = $complaint->resolveTargetSeller();
        $isSellerOwnedProduct = $targetSeller && $targetSeller->role === 'seller';

        $allReady = $this->baseReadyStockQuery($productId, $vccService)
            ->with('seller')
            ->orderBy('id', 'asc')
            ->get();

        if ($allReady->isEmpty()) {
            return [
                'stocks' => collect(),
                'primary_source' => 'none',
                'seller_stock_count' => 0,
                'admin_stock_count' => 0,
            ];
        }

        $adminIds = User::where('role', 'admin')->pluck('id')->all();

        $adminStocks = $allReady->filter(function (StockUnit $u) use ($adminIds) {
            return $u->seller_id === null || in_array((int) $u->seller_id, $adminIds, true);
        })->values();

        if ($isSellerOwnedProduct) {
            $sellerStocks = $allReady->filter(function (StockUnit $u) use ($targetSeller) {
                return (int) $u->seller_id === (int) $targetSeller->id;
            })->values();

            $otherStocks = $allReady->reject(function (StockUnit $u) use ($targetSeller) {
                return (int) $u->seller_id === (int) $targetSeller->id;
            })->values();

            // Prioritize target seller's stock first, then Admin/other warehouse stock
            $ordered = $sellerStocks->concat($otherStocks)->values();

            return [
                'stocks' => $ordered,
                'primary_source' => $sellerStocks->isNotEmpty() ? 'seller' : 'warehouse_fallback',
                'seller_stock_count' => $sellerStocks->count(),
                'admin_stock_count' => $adminStocks->count(),
            ];
        }

        // Admin-owned product (creator_id = null or creator is admin): prioritize Admin stock first
        $otherStocks = $allReady->reject(function (StockUnit $u) use ($adminIds) {
            return $u->seller_id === null || in_array((int) $u->seller_id, $adminIds, true);
        })->values();

        $ordered = $adminStocks->concat($otherStocks)->values();

        return [
            'stocks' => $ordered,
            'primary_source' => $adminStocks->isNotEmpty() ? 'admin' : 'warehouse_fallback',
            'seller_stock_count' => $otherStocks->count(),
            'admin_stock_count' => $adminStocks->count(),
        ];
    }

    /**
     * Atomically execute a stock replacement for a complaint.
     *
     * Supports:
     * - Warehouse stock replacement (locks stock unit with lockForUpdate(), verifies product_id,
     *   ownership for sellers, is_sold = false, sold_order_id IS NULL, stock_status ready/null)
     * - Optional quarantine of the damaged stock unit (saved_for_verification + cooldown)
     * - Manual replacement text entry
     *
     * @param  array{mode?: string, replacement_stock_id?: int|null, problem_stock_id?: int|null, replacement_data?: string|null, refund_note?: string|null}  $options
     * @return array{ok: bool, error?: string, complaint?: ComplaintCase, new_stock?: StockUnit|null, problem_stock?: StockUnit|null}
     */
    public function executeReplacement(
        int $complaintId,
        array $options,
        int $actorId,
        bool $forAdmin = true,
        ?int $restrictSellerId = null
    ): array {
        $mode = $options['mode'] ?? null;
        $newStockId = !empty($options['replacement_stock_id']) ? (int) $options['replacement_stock_id'] : null;
        $problemStockId = !empty($options['problem_stock_id']) ? (int) $options['problem_stock_id'] : null;
        $manualData = trim((string) ($options['replacement_data'] ?? ''));
        $customNote = trim((string) ($options['refund_note'] ?? ''));

        if ($mode === null) {
            $mode = $newStockId ? 'stock' : 'manual';
        }

        if ($mode === 'stock' && !$newStockId) {
            return ['ok' => false, 'error' => __('Silakan pilih stok pengganti dari gudang atau gunakan mode input manual.')];
        }

        if ($mode === 'manual' && $manualData === '') {
            return ['ok' => false, 'error' => __('Data akun pengganti manual wajib diisi.')];
        }

        $result = ['ok' => false, 'error' => __('Gagal memproses penggantian akun.')];

        DB::transaction(function () use (
            $complaintId,
            $mode,
            $newStockId,
            $problemStockId,
            $manualData,
            $customNote,
            $actorId,
            $forAdmin,
            $restrictSellerId,
            &$result
        ) {
            $complaint = ComplaintCase::with(['order.items.product', 'orderItem.product', 'product', 'seller'])
                ->where('id', $complaintId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$forAdmin && $restrictSellerId !== null) {
                $ownsComplaint = ((int) $complaint->seller_id === $restrictSellerId)
                    || ($complaint->seller_id === null && $complaint->order && StockUnit::where('sold_order_id', $complaint->order_id)->where('seller_id', $restrictSellerId)->exists());

                if (!$ownsComplaint) {
                    $result = ['ok' => false, 'error' => __('Anda tidak berhak memproses komplain ini.')];
                    return;
                }
            }

            $targetProduct = $complaint->resolveTargetProduct();
            $productId = (int) ($targetProduct?->id ?? 0);

            $problemUnit = null;
            if ($problemStockId && $complaint->order_id) {
                $problemQuery = StockUnit::where('id', $problemStockId)
                    ->where('sold_order_id', $complaint->order_id)
                    ->where('is_sold', true)
                    ->lockForUpdate();

                if ($productId > 0) {
                    $problemQuery->where('product_id', $productId);
                }
                if (!$forAdmin && $restrictSellerId !== null) {
                    $problemQuery->where('seller_id', $restrictSellerId);
                }

                $problemUnit = $problemQuery->first();
            }

            $newStock = null;
            $noteLines = [__('Mengirimkan akun pengganti.')];
            if ($customNote !== '') {
                $noteLines[] = $customNote;
            }

            if ($mode === 'stock') {
                $stockQuery = StockUnit::where('id', $newStockId)
                    ->where('is_sold', false)
                    ->whereNull('sold_order_id')
                    ->where(function (Builder $q) {
                        $q->where('stock_status', 'ready')
                            ->orWhereNull('stock_status');
                    })
                    ->lockForUpdate();

                if ($productId > 0) {
                    $stockQuery->where('product_id', $productId);
                }
                if (!$forAdmin && $restrictSellerId !== null) {
                    $stockQuery->where('seller_id', $restrictSellerId);
                }
                if ($problemUnit && !empty($problemUnit->vcc_service)) {
                    $stockQuery->where('vcc_service', $problemUnit->vcc_service);
                }

                $newStock = $stockQuery->first();

                if (!$newStock) {
                    $result = [
                        'ok' => false,
                        'error' => __('Stok pengganti yang dipilih sudah tidak tersedia atau baru saja terjual. Silakan muat ulang halaman dan pilih stok lain.'),
                    ];
                    return;
                }

                // If a specific damaged unit was selected, quarantine it (same convention as Order replaceStock)
                if ($problemUnit) {
                    $ownerSeller = $problemUnit->seller_id ? User::find($problemUnit->seller_id) : null;
                    $saveHours = $ownerSeller
                        ? (int) ($ownerSeller->seller_save_hours ?? 80)
                        : (int) (\App\Models\BotSetting::where('key', 'github_pack.save_hours')->value('value') ?? 80);

                    $problemUnit->is_sold = false;
                    $problemUnit->sold_order_id = null;
                    $problemUnit->stock_status = 'saved_for_verification';
                    $problemUnit->available_at = now()->addHours($saveHours);
                    $problemUnit->is_replaced = false;
                    $problemUnit->replaced_at = null;
                    $problemUnit->replaced_from_stock_id = null;
                    $problemUnit->save();
                }

                $newStock->is_sold = true;
                $newStock->sold_order_id = $complaint->order_id;
                $newStock->stock_status = 'sold';
                $newStock->is_replaced = true;
                $newStock->replaced_at = now();
                $newStock->replaced_from_stock_id = $problemUnit?->id;
                $newStock->save();

                $noteLines[] = "Akun Pengganti:\n" . $newStock->raw_text;
            } else {
                // Manual replacement: optionally quarantine the damaged unit if chosen
                if ($problemUnit) {
                    $ownerSeller = $problemUnit->seller_id ? User::find($problemUnit->seller_id) : null;
                    $saveHours = $ownerSeller
                        ? (int) ($ownerSeller->seller_save_hours ?? 80)
                        : (int) (\App\Models\BotSetting::where('key', 'github_pack.save_hours')->value('value') ?? 80);

                    $problemUnit->is_sold = false;
                    $problemUnit->sold_order_id = null;
                    $problemUnit->stock_status = 'saved_for_verification';
                    $problemUnit->available_at = now()->addHours($saveHours);
                    $problemUnit->is_replaced = false;
                    $problemUnit->replaced_at = null;
                    $problemUnit->replaced_from_stock_id = null;
                    $problemUnit->save();
                }

                $noteLines[] = "Akun Pengganti (Manual):\n" . $manualData;
            }

            $complaint->update([
                'status' => 'done',
                'refund_note' => implode("\n", $noteLines),
                'closed_at' => now(),
                'updated_at' => now(),
            ]);

            $auditDetail = "status=replacement; mode={$mode}; ref={$complaint->complaint_ref}";
            if ($newStock) {
                $auditDetail .= "; new_stock_id={$newStock->id}";
            }
            if ($problemUnit) {
                $auditDetail .= "; problem_stock_id={$problemUnit->id}";
            }

            DB::table('audit_logs')->insert([
                'action' => $forAdmin ? 'complaint_stock_replaced' : 'seller_complaint_stock_replaced',
                'actor_id' => $actorId,
                'entity_type' => 'complaint_case',
                'entity_id' => $complaint->id,
                'detail' => $auditDetail,
                'created_at' => now(),
            ]);

            $result = [
                'ok' => true,
                'complaint' => $complaint->fresh(['order.items.product', 'orderItem.product', 'product', 'seller', 'customer']),
                'new_stock' => $newStock,
                'problem_stock' => $problemUnit,
            ];
        });

        return $result;
    }

    /**
     * Find and lock a single replacement unit for Order-level replaceStock / replaceStockBulk.
     * Supports Admin-owned stock (`seller_id IS NULL` or any admin user ID) and VCC service matching.
     */
    public function findAndLockOrderReplacementUnit(StockUnit $problemUnit, array $excludeIds = []): ?StockUnit
    {
        $query = $this->baseReadyStockQuery(
            (int) $problemUnit->product_id,
            !empty($problemUnit->vcc_service) ? (string) $problemUnit->vcc_service : null
        );

        if (!empty($excludeIds)) {
            $query->whereNotIn('id', $excludeIds);
        }

        $adminIds = User::where('role', 'admin')->pluck('id')->all();
        $isProblemAdminStock = $problemUnit->seller_id === null || in_array((int) $problemUnit->seller_id, $adminIds, true);

        if ($isProblemAdminStock) {
            $query->where(function (Builder $q) use ($adminIds) {
                $q->whereNull('seller_id');
                if (!empty($adminIds)) {
                    $q->orWhereIn('seller_id', $adminIds);
                }
            });
        } else {
            $query->where('seller_id', $problemUnit->seller_id);
        }

        return $query->orderBy('id', 'asc')->lockForUpdate()->first();
    }
}
