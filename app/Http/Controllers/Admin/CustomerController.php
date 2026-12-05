<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->get('type', 'wholesale');
        $customers = Customer::query()
            ->when($type !== 'all', fn ($q) => $q->where('type', $type))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")
                ->orWhere('business_name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")))
            ->withSum(['invoices as invoiced' => fn ($q) => $q->where('status', '!=', 'void')], 'total')
            ->withSum('payments as paid', 'amount')
            ->withCount('orders')
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('wholesale.customers.index', compact('customers', 'type'));
    }

    public function create(Request $request)
    {
        return view('wholesale.customers.form', ['customer' => new Customer(['type' => $request->get('type', 'wholesale'), 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->validated($request));

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer added.');
    }

    public function show(Customer $customer)
    {
        $invoices = $customer->invoices()->latest('invoice_date')->latest('id')->paginate(15);
        $payments = $customer->payments()->with('invoice')->latest('payment_date')->latest('id')->limit(30)->get();
        $orders = $customer->orders()->latest()->limit(10)->get();
        $openInvoices = $customer->invoices()->whereIn('status', ['unpaid', 'partial'])->orderBy('invoice_date')->get();

        return view('wholesale.customers.show', compact('customer', 'invoices', 'payments', 'orders', 'openInvoices'));
    }

    public function edit(Customer $customer)
    {
        return view('wholesale.customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validated($request, $customer));

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer updated.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->invoices()->exists() || $customer->payments()->exists() || $customer->orders()->exists()) {
            $customer->update(['is_active' => false]);

            return back()->with('success', 'Customer has history, so it was marked inactive instead of deleted.');
        }
        $customer->delete();

        return redirect()->route('admin.customers.index')->with('success', 'Customer deleted.');
    }

    /** JSON lookup for pickers (POS, orders). */
    public function search(Request $request)
    {
        $s = trim((string) $request->q);

        return Customer::where('is_active', true)
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")->orWhere('business_name', 'like', "%{$s}%"))
            ->limit(15)->get(['id', 'name', 'business_name', 'phone', 'address', 'city', 'type']);
    }

    private function validated(Request $request, ?Customer $customer = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:120',
            'type' => ['required', Rule::in(['retail', 'wholesale'])],
            'business_name' => 'nullable|string|max:150',
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('customers', 'phone')->ignore($customer)],
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:80',
            'credit_limit' => 'nullable|numeric|min:0',
            'opening_balance' => 'nullable|numeric',
            'notes' => 'nullable|string|max:1000',
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
