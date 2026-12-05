<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Invoice;
use App\Models\ProductVariant;
use App\Services\DocumentNumber;
use App\Services\InventoryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request)
    {
        $invoices = Invoice::with('customer')
            ->when($request->status === 'overdue', fn ($q) => $q->whereIn('status', ['unpaid', 'partial'])->whereDate('due_date', '<', today()))
            ->when($request->status && $request->status !== 'overdue', fn ($q) => $q->where('status', $request->status))
            ->when($request->customer, fn ($q, $c) => $q->where('customer_id', $c))
            ->when($request->q, fn ($q, $s) => $q->where('invoice_no', 'like', "%{$s}%"))
            ->when($request->from, fn ($q, $d) => $q->whereDate('invoice_date', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('invoice_date', '<=', $d))
            ->latest('invoice_date')->latest('id')->paginate(25)->withQueryString();

        $outstanding = Invoice::whereIn('status', ['unpaid', 'partial'])->selectRaw('SUM(total - paid_amount) v')->value('v');

        return view('wholesale.invoices.index', [
            'invoices' => $invoices,
            'outstanding' => (float) $outstanding,
            'customers' => Customer::wholesale()->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $customers = Customer::wholesale()->where('is_active', true)->orderBy('name')->get();

        return view('wholesale.invoices.create', [
            'customers' => $customers,
            // Current balance and limit per customer, for the credit warning on the form.
            'credit' => $customers->mapWithKeys(fn ($c) => [$c->id => ['balance' => $c->balance, 'limit' => (float) $c->credit_limit]]),
            'selectedCustomer' => $request->customer,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')],
            'invoice_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:invoice_date',
            'discount' => 'nullable|numeric|min:0',
            'paid_now' => 'nullable|numeric|min:0',
            'payment_method' => ['nullable', Rule::in(array_keys(CustomerPayment::METHODS))],
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.variant_id' => 'required|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ], ['items.required' => 'Add at least one product to the invoice.']);

        $invoice = DB::transaction(function () use ($data) {
            $subtotal = collect($data['items'])->sum(fn ($i) => $i['quantity'] * $i['unit_price']);
            $total = max(0, $subtotal - ($data['discount'] ?? 0));

            $invoice = Invoice::create([
                'invoice_no' => DocumentNumber::next(Invoice::class, 'invoice_no', 'INV'),
                'customer_id' => $data['customer_id'],
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $data['discount'] ?? 0,
                'total' => $total,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($data['items'] as $row) {
                $variant = ProductVariant::with('product')->findOrFail($row['variant_id']);
                $cost = $this->inventory->deduct($variant, (int) $row['quantity'], 'wholesale', $invoice, "Invoice {$invoice->invoice_no}");
                $invoice->items()->create([
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_name' => $variant->name,
                    'quantity' => $row['quantity'],
                    'unit_price' => $row['unit_price'],
                    'unit_cost' => $cost,
                    'line_total' => $row['quantity'] * $row['unit_price'],
                ]);
            }

            $paidNow = min((float) ($data['paid_now'] ?? 0), $total);
            if ($paidNow > 0) {
                $invoice->payments()->create([
                    'customer_id' => $invoice->customer_id,
                    'payment_date' => $data['invoice_date'],
                    'amount' => $paidNow,
                    'method' => $data['payment_method'] ?? 'cash',
                    'created_by' => auth()->id(),
                ]);
            }
            $invoice->refreshPaymentStatus();

            return $invoice;
        });

        return redirect()->route('admin.invoices.show', $invoice)->with('success', "Invoice {$invoice->invoice_no} created and stock updated.");
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['customer', 'items', 'payments', 'creator']);

        return view('wholesale.invoices.show', compact('invoice'));
    }

    public function pdf(Invoice $invoice)
    {
        $invoice->load(['customer', 'items', 'payments']);

        return Pdf::loadView('wholesale.invoices.pdf', compact('invoice'))
            ->setPaper('a4')
            ->stream($invoice->invoice_no.'.pdf');
    }

    /** Cancel an invoice: stock goes back and it no longer counts toward the customer's balance. */
    public function void(Invoice $invoice)
    {
        if ($invoice->status === 'void') {
            return back();
        }
        if ($invoice->payments()->exists()) {
            return back()->with('error', 'This invoice has payments. Delete its payments first, then void it.');
        }

        DB::transaction(function () use ($invoice) {
            // Lock and re-check, so a double click can't return the stock twice.
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->first();
            if ($invoice->status === 'void') {
                return;
            }
            $this->inventory->restore($invoice, 'wholesale_void', "Invoice {$invoice->invoice_no} voided");
            $invoice->update(['status' => 'void']);
        });

        return back()->with('success', 'Invoice voided and stock returned.');
    }
}
