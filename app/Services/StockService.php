<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class StockService
{
    public function recordMovement(
        Item $item,
        string $type,
        float $qty,
        float $unitCost = 0,
        ?string $refType = null,
        ?int $refId = null,
        ?string $note = null,
        ?int $userId = null,
    ): StockMovement {
        return DB::transaction(function () use ($item, $type, $qty, $unitCost, $refType, $refId, $note, $userId) {
            $lockedItem = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

            $before = (float) $lockedItem->current_stock;
            $delta = match ($type) {
                'in' => abs($qty),
                'out', 'waste' => -abs($qty),
                'adjustment' => $qty,
                default => throw new RuntimeException("Tipe mutasi stok tidak dikenal: {$type}"),
            };

            $after = round($before + $delta, 3);
            if ($after < 0) {
                throw new RuntimeException(
                    "Stok {$lockedItem->name} tidak mencukupi (tersedia {$before}, diminta ".abs($delta).').'
                );
            }

            $avgCost = (float) $lockedItem->avg_cost;
            if ($type === 'in' && $delta > 0 && $unitCost > 0) {
                $totalOldValue = $before * $avgCost;
                $totalNewValue = $delta * $unitCost;
                $totalQty = $before + $delta;
                $avgCost = $totalQty > 0 ? round(($totalOldValue + $totalNewValue) / $totalQty, 2) : $unitCost;
            }

            $lockedItem->update([
                'current_stock' => $after,
                'avg_cost' => $avgCost,
            ]);

            return StockMovement::create([
                'item_id' => $lockedItem->id,
                'type' => $type,
                'qty' => $delta,
                'stock_before' => $before,
                'stock_after' => $after,
                'unit_cost' => $unitCost > 0 ? $unitCost : $avgCost,
                'reference_type' => $refType,
                'reference_id' => $refId,
                'note' => $note,
                'user_id' => $userId,
            ]);
        });
    }

    public function receivePurchaseOrder(
        PurchaseOrder $po,
        array $receivedQuantities,
        User $receiver,
        ?string $note = null,
    ): GoodsReceipt {
        if (in_array($po->status, ['received', 'cancelled'], true)) {
            throw new RuntimeException('Purchase Order sudah selesai atau dibatalkan.');
        }

        return DB::transaction(function () use ($po, $receivedQuantities, $receiver, $note) {
            $receipt = GoodsReceipt::create([
                'purchase_order_id' => $po->id,
                'receipt_number' => 'GR-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                'received_date' => now()->toDateString(),
                'received_by' => $receiver->id,
                'note' => $note,
            ]);

            $anyReceived = false;
            foreach ($po->items()->with('item')->get() as $poItem) {
                $qtyNow = (float) ($receivedQuantities[$poItem->id] ?? 0);
                if ($qtyNow <= 0) {
                    continue;
                }

                $remaining = round((float) $poItem->qty_ordered - (float) $poItem->qty_received, 3);
                if ($qtyNow > $remaining) {
                    throw new RuntimeException(
                        "Jumlah diterima untuk {$poItem->item->name} ({$qtyNow}) melebihi sisa pesanan ({$remaining})."
                    );
                }

                $anyReceived = true;
                $receipt->items()->create([
                    'purchase_order_item_id' => $poItem->id,
                    'item_id' => $poItem->item_id,
                    'qty_received' => $qtyNow,
                    'unit_price' => $poItem->unit_price,
                ]);

                $poItem->increment('qty_received', $qtyNow);

                $this->recordMovement(
                    item: $poItem->item,
                    type: 'in',
                    qty: $qtyNow,
                    unitCost: $poItem->unit_price,
                    refType: GoodsReceipt::class,
                    refId: $receipt->id,
                    note: "Penerimaan PO {$po->po_number} ({$receipt->receipt_number})",
                    userId: $receiver->id,
                );
            }

            if (! $anyReceived) {
                throw new RuntimeException('Masukkan minimal satu jumlah barang yang diterima.');
            }

            $allReceived = $po->items()->get()->every(fn ($i) => $i->qty_received >= $i->qty_ordered);
            $po->update([
                'status' => $allReceived ? 'received' : 'partial',
            ]);

            return $receipt->fresh('items.item');
        });
    }

    public function completeOpname(StockOpname $opname, User $user): void
    {
        if ($opname->status === 'completed') {
            throw new RuntimeException('Stock opname sudah diselesaikan.');
        }

        DB::transaction(function () use ($opname, $user) {
            foreach ($opname->items()->with('item')->get() as $line) {
                if (abs($line->difference) > 0.0001) {
                    $this->recordMovement(
                        item: $line->item,
                        type: 'adjustment',
                        qty: $line->difference,
                        unitCost: $line->item->avg_cost,
                        refType: StockOpname::class,
                        refId: $opname->id,
                        note: "Penyesuaian Stock Opname {$opname->code}".($line->note ? ": {$line->note}" : ''),
                        userId: $user->id,
                    );
                }
            }

            $opname->update(['status' => 'completed']);
        });
    }
}
