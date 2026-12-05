<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerPaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = CustomerPayment::with(['customer', 'invoice'])
            ->when($request->from, fn ($q, $d) => $q->whereDate('payment_date', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('payment_date', '<=', $d))
            ->when($request->customer, fn ($q, $c) => $q->where('customer_id', $c))
            ->latest('payment_date')->latest('id')->paginate(30)->withQueryString();

        return view('wholesale.payments', [
            'payments' => $payments,
            'customers' => Customer::wholesale()->orderBy('name')->get(),
        ]);
    }

    /**
     * Record money received from a wholesale customer. If no invoice is picked, the amount
     * pays off the oldest open invoices first; anything left over stays as credit on account.
     */
    public function store(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'method' => ['required', Rule::in(array_keys(CustomerPayment::METHODS))],
            'invoice_id' => ['nullable', Rule::exists('invoices', 'id')->where('customer_id', $customer->id)],
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($customer, $data) {
            $remaining = (float) $data['amount'];
            $base = collect($data)->only(['payment_date', 'method', 'reference', 'notes'])->all()
                + ['customer_id' => $customer->id, 'created_by' => auth()->id()];

            $invoices = ! empty($data['invoice_id'])
                ? Invoice::whereKey($data['invoice_id'])->get()
                : $customer->invoices()->whereIn('status', ['unpaid', 'partial'])->orderBy('invoice_date')->orderBy('id')->get();

            foreach ($invoices as $invoice) {
                if ($remaining <= 0) {
                    break;
                }
                $apply = min($remaining, $invoice->balance);
                if ($apply <= 0) {
                    continue;
                }
                CustomerPayment::create($base + ['invoice_id' => $invoice->id, 'amount' => $apply]);
                $invoice->refreshPaymentStatus();
                $remaining -= $apply;
            }

            if ($remaining > 0.004) {
                CustomerPayment::create($base + ['invoice_id' => null, 'amount' => round($remaining, 2)]);
            }
        });

        return back()->with('success', 'Payment of '.money($data['amount']).' recorded.');
    }

    public function destroy(CustomerPayment $payment)
    {
        DB::transaction(function () use ($payment) {
            $invoice = $payment->invoice;
            $payment->delete();
            $invoice?->refreshPaymentStatus();
        });

        return back()->with('success', 'Payment deleted.');
    }
}
