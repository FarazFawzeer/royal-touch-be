<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Services\DocumentNumber;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PosController extends Controller
{
    public function __construct(private InventoryService $inventory) {}

    public function index()
    {
        $todayTotal = Sale::where('status', 'completed')->whereDate('created_at', today())->sum('total');
        $todayCount = Sale::where('status', 'completed')->whereDate('created_at', today())->count();

        return view('pos.index', compact('todayTotal', 'todayCount'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.variant_id' => 'required|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => ['required', Rule::in(['cash', 'card', 'bank_transfer'])],
            'amount_tendered' => 'nullable|numeric|min:0',
            'customer_id' => 'nullable|exists:customers,id',
        ]);

        $sale = DB::transaction(function () use ($data) {
            $subtotal = collect($data['items'])->sum(fn ($i) => $i['quantity'] * $i['unit_price'] - ($i['discount'] ?? 0));
            $total = max(0, round($subtotal - ($data['discount'] ?? 0), 2));
            $tendered = $data['payment_method'] === 'cash' ? (float) ($data['amount_tendered'] ?? $total) : $total;

            if ($tendered + 0.001 < $total) {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount_tendered' => 'Cash given is less than the total.']);
            }

            $sale = Sale::create([
                'sale_no' => DocumentNumber::next(Sale::class, 'sale_no', 'RC'),
                'customer_id' => $data['customer_id'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $data['discount'] ?? 0,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'amount_tendered' => $tendered,
                'change_due' => round($tendered - $total, 2),
                'cashier_id' => auth()->id(),
            ]);

            foreach ($data['items'] as $row) {
                $variant = ProductVariant::with('product')->findOrFail($row['variant_id']);
                $cost = $this->inventory->deduct($variant, (int) $row['quantity'], 'pos_sale', $sale, "Receipt {$sale->sale_no}");
                $sale->items()->create([
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_name' => $variant->name,
                    'quantity' => $row['quantity'],
                    'unit_price' => $row['unit_price'],
                    'unit_cost' => $cost,
                    'discount' => $row['discount'] ?? 0,
                    'line_total' => $row['quantity'] * $row['unit_price'] - ($row['discount'] ?? 0),
                ]);
            }

            return $sale;
        });

        return response()->json([
            'success' => true,
            'sale_no' => $sale->sale_no,
            'change_due' => (float) $sale->change_due,
            'receipt_url' => route('admin.pos.receipt', $sale),
        ]);
    }

    public function sales(Request $request)
    {
        $sales = Sale::with('cashier')->withCount('items')
            ->when($request->q, fn ($q, $s) => $q->where('sale_no', 'like', "%{$s}%"))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest()->paginate(30)->withQueryString();

        return view('pos.sales', compact('sales'));
    }

    public function receipt(Sale $sale)
    {
        $sale->load(['items', 'cashier']);

        return view('pos.receipt', compact('sale'));
    }

    public function void(Sale $sale)
    {
        abort_unless(auth()->user()->canAccess('reports') || auth()->user()->isSuperAdmin(), 403, 'Only a manager can void a sale.');
        if ($sale->status === 'void') {
            return back();
        }

        DB::transaction(function () use ($sale) {
            // Lock and re-check, so a double click can't return the stock twice.
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->first();
            if ($sale->status === 'void') {
                return;
            }
            $this->inventory->restore($sale, 'pos_void', "Receipt {$sale->sale_no} voided");
            $sale->update(['status' => 'void']);
        });

        return back()->with('success', "Sale {$sale->sale_no} voided and stock returned.");
    }
}
