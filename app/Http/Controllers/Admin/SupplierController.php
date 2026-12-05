<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $suppliers = Supplier::withCount('purchases')
            ->withSum('purchases as total_purchased', 'total')
            ->withSum('purchases as total_paid', 'paid_amount')
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('purchases.suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('purchases.suppliers.form', ['supplier' => new Supplier(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $supplier = Supplier::create($this->validated($request));

        return redirect()->route('admin.suppliers.show', $supplier)->with('success', 'Supplier added.');
    }

    public function show(Supplier $supplier)
    {
        $purchases = $supplier->purchases()->latest('purchase_date')->paginate(15);
        $payments = $supplier->payments()->latest('payment_date')->limit(20)->get();

        return view('purchases.suppliers.show', compact('supplier', 'purchases', 'payments'));
    }

    public function edit(Supplier $supplier)
    {
        return view('purchases.suppliers.form', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->validated($request));

        return redirect()->route('admin.suppliers.show', $supplier)->with('success', 'Supplier updated.');
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->purchases()->exists()) {
            $supplier->update(['is_active' => false]);

            return back()->with('success', 'Supplier has purchases, so it was marked inactive instead of deleted.');
        }
        $supplier->delete();

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:150',
            'contact_person' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
