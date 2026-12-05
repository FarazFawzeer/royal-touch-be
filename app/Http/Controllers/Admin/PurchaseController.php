<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\DocumentNumber;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request)
    {
        $purchases = Purchase::with('supplier')->withCount('items')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('reference', 'like', "%{$s}%")->orWhere('supplier_invoice_no', 'like', "%{$s}%")))
            ->when($request->supplier, fn ($q, $s) => $q->where('supplier_id', $s))
            ->when($request->from, fn ($q, $d) => $q->whereDate('purchase_date', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('purchase_date', '<=', $d))
            ->when($request->payment === 'due', fn ($q) => $q->whereColumn('paid_amount', '<', 'total'))
            ->latest('purchase_date')->latest('id')->paginate(20)->withQueryString();

        return view('purchases.index', [
            'purchases' => $purchases,
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('purchases.create', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'supplier_invoice_no' => 'nullable|string|max:100',
            'discount' => 'nullable|numeric|min:0',
            'shipping' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.variant_id' => 'required|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'items.*.batch_no' => 'nullable|string|max:60',
            'items.*.expiry_date' => 'nullable|date',
        ], ['items.required' => 'Add at least one product to the purchase.']);

        $purchase = DB::transaction(function () use ($data) {
            $subtotal = collect($data['items'])->sum(fn ($i) => $i['quantity'] * $i['unit_cost']);
            $total = max(0, $subtotal - ($data['discount'] ?? 0) + ($data['shipping'] ?? 0));
            $paid = min((float) ($data['paid_amount'] ?? 0), $total);

            $purchase = Purchase::create([
                'reference' => DocumentNumber::next(Purchase::class, 'reference', 'PO'),
                'supplier_id' => $data['supplier_id'],
                'purchase_date' => $data['purchase_date'],
                'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $data['discount'] ?? 0,
                'shipping' => $data['shipping'] ?? 0,
                'total' => $total,
                'paid_amount' => $paid,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($data['items'] as $row) {
                $item = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_variant_id' => $row['variant_id'],
                    'quantity' => $row['quantity'],
                    'unit_cost' => $row['unit_cost'],
                    'batch_no' => $row['batch_no'] ?? null,
                    'expiry_date' => $row['expiry_date'] ?? null,
                    'line_total' => $row['quantity'] * $row['unit_cost'],
                ]);

                $this->inventory->receive(ProductVariant::findOrFail($row['variant_id']), (int) $row['quantity'],
                    (float) $row['unit_cost'], 'purchase', $purchase, [
                        'purchase_item_id' => $item->id,
                        'batch_no' => $row['batch_no'] ?? null,
                        'expiry_date' => $row['expiry_date'] ?? null,
                    ]);
            }

            if ($paid > 0) {
                SupplierPayment::create([
                    'supplier_id' => $purchase->supplier_id,
                    'purchase_id' => $purchase->id,
                    'payment_date' => $data['purchase_date'],
                    'amount' => $paid,
                    'method' => $data['payment_method'] ?? 'cash',
                    'created_by' => auth()->id(),
                ]);
            }

            return $purchase;
        });

        return redirect()->route('admin.purchases.show', $purchase)->with('success', "Purchase {$purchase->reference} saved and stock updated.");
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['supplier', 'items.variant.product', 'items.batch', 'payments', 'creator']);

        return view('purchases.show', compact('purchase'));
    }

    public function addPayment(Request $request, Purchase $purchase)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:'.max(0.01, $purchase->balance),
            'payment_date' => 'required|date',
            'method' => 'required|string|max:30',
            'reference' => 'nullable|string|max:100',
        ]);

        DB::transaction(function () use ($purchase, $data) {
            $purchase->payments()->create($data + ['supplier_id' => $purchase->supplier_id, 'created_by' => auth()->id()]);
            $purchase->update(['paid_amount' => $purchase->payments()->sum('amount')]);
        });

        return back()->with('success', 'Payment to supplier recorded.');
    }

    /** Delete a purchase only while none of its stock has been sold or adjusted. */
    public function destroy(Purchase $purchase)
    {
        $purchase->load('items.batch');
        foreach ($purchase->items as $item) {
            if ($item->batch && $item->batch->qty_remaining < $item->batch->qty_received) {
                return back()->with('error', 'Some of this stock has already been sold, so the purchase cannot be deleted. Use a stock adjustment instead.');
            }
        }

        DB::transaction(function () use ($purchase) {
            foreach ($purchase->items as $item) {
                if ($item->batch) {
                    $this->inventory->deduct($item->variant, $item->quantity, 'purchase_void', $purchase, "Purchase {$purchase->reference} deleted");
                }
            }
            $purchase->payments()->delete();
            $purchase->items()->delete();
            $purchase->delete();
        });

        return redirect()->route('admin.purchases.index')->with('success', 'Purchase deleted and stock removed.');
    }
}
