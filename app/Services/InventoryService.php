<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\StockBatch;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The one place stock changes. Every change writes a stock movement and keeps
 * product_variants.stock_qty in sync, so the admin panel and the website always agree.
 *
 * Stock is held in batches (one per purchase line) so expiry dates and costs are known.
 * Sales take stock from the batch that expires first (then the oldest), which also
 * gives the real cost of goods sold for the profit report.
 */
class InventoryService
{
    /** Add stock as a new batch. */
    public function receive(
        ProductVariant $variant,
        int $qty,
        float $unitCost,
        string $type,
        ?Model $reference = null,
        array $batch = [],
        ?string $note = null,
    ): StockBatch {
        return DB::transaction(function () use ($variant, $qty, $unitCost, $type, $reference, $batch, $note) {
            $stockBatch = StockBatch::create([
                'product_variant_id' => $variant->id,
                'purchase_item_id' => $batch['purchase_item_id'] ?? null,
                'batch_no' => $batch['batch_no'] ?? null,
                'expiry_date' => $batch['expiry_date'] ?? null,
                'qty_received' => $qty,
                'qty_remaining' => $qty,
                'unit_cost' => $unitCost,
            ]);

            $this->log($variant, $stockBatch, $type, $qty, $unitCost, $reference, $note);

            ProductVariant::whereKey($variant->id)->increment('stock_qty', $qty);
            if ($type === 'purchase' && $unitCost > 0) {
                ProductVariant::whereKey($variant->id)->update(['cost_price' => $unitCost]);
            }

            return $stockBatch;
        });
    }

    /**
     * Take stock out, first-expiry-first-out. Returns the average unit cost of what was taken.
     *
     * @throws ValidationException when there is not enough stock
     */
    public function deduct(ProductVariant $variant, int $qty, string $type, ?Model $reference = null, ?string $note = null): float
    {
        return DB::transaction(function () use ($variant, $qty, $type, $reference, $note) {
            $batches = StockBatch::where('product_variant_id', $variant->id)
                ->where('qty_remaining', '>', 0)
                ->orderByRaw('expiry_date IS NULL')   // batches with an expiry go first
                ->orderBy('expiry_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $available = (int) $batches->sum('qty_remaining');
            if ($available < $qty) {
                throw ValidationException::withMessages([
                    'stock' => "Not enough stock for {$variant->full_name}: {$available} available, {$qty} needed.",
                ]);
            }

            $remaining = $qty;
            $totalCost = 0;
            foreach ($batches as $batch) {
                if ($remaining <= 0) {
                    break;
                }
                $take = min($remaining, $batch->qty_remaining);
                $batch->decrement('qty_remaining', $take);
                $this->log($variant, $batch, $type, -$take, (float) $batch->unit_cost, $reference, $note);
                $totalCost += $take * (float) $batch->unit_cost;
                $remaining -= $take;
            }

            ProductVariant::whereKey($variant->id)->decrement('stock_qty', $qty);

            return $qty > 0 ? round($totalCost / $qty, 2) : 0;
        });
    }

    /**
     * Put back everything still taken out for a document (order, sale, invoice), into the
     * same batches it came from. Safe to call twice: it only returns the net amount still out.
     */
    public function restore(Model $reference, string $type, ?string $note = null): void
    {
        DB::transaction(function () use ($reference, $type, $note) {
            $net = StockMovement::where('reference_type', $reference->getMorphClass())
                ->where('reference_id', $reference->getKey())
                ->selectRaw('product_variant_id, stock_batch_id, SUM(quantity) as qty, MAX(unit_cost) as unit_cost')
                ->groupBy('product_variant_id', 'stock_batch_id')
                ->get();

            foreach ($net as $row) {
                if ($row->qty >= 0) {
                    continue;
                }
                $back = (int) abs($row->qty);
                $batch = $row->stock_batch_id ? StockBatch::lockForUpdate()->find($row->stock_batch_id) : null;
                $batch?->increment('qty_remaining', $back);

                $variant = ProductVariant::withTrashed()->find($row->product_variant_id);
                $this->log($variant, $batch, $type, $back, (float) $row->unit_cost, $reference, $note);
                ProductVariant::withTrashed()->whereKey($variant->id)->increment('stock_qty', $back);
            }
        });
    }

    /** Manual correction from the stock page: positive adds a batch, negative takes stock out. */
    public function adjust(ProductVariant $variant, int $change, string $note, ?string $expiry = null, ?string $batchNo = null): void
    {
        if ($change > 0) {
            $this->receive($variant, $change, (float) $variant->cost_price, 'adjustment', null,
                ['expiry_date' => $expiry, 'batch_no' => $batchNo], $note);
        } elseif ($change < 0) {
            $this->deduct($variant, abs($change), 'adjustment', null, $note);
        }
    }

    private function log(ProductVariant $variant, ?StockBatch $batch, string $type, int $qty, float $unitCost, ?Model $reference, ?string $note): void
    {
        StockMovement::create([
            'product_variant_id' => $variant->id,
            'stock_batch_id' => $batch?->id,
            'type' => $type,
            'quantity' => $qty,
            'unit_cost' => $unitCost,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'note' => $note,
            'user_id' => auth()->id(),
        ]);
    }
}
