<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    use HandlesUploads;

    public const METHODS = ['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'card' => 'Card', 'cheque' => 'Cheque'];

    public function index(Request $request)
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to = $request->get('to', now()->toDateString());

        $query = Expense::with(['category', 'creator'])
            ->whereBetween('expense_date', [$from, $to])
            ->when($request->category, fn ($q, $c) => $q->where('expense_category_id', $c))
            ->when($request->q, fn ($q, $s) => $q->where('description', 'like', "%{$s}%"));

        $total = (clone $query)->sum('amount');
        $byCategory = (clone $query)->reorder()->selectRaw('expense_category_id, SUM(amount) total')
            ->groupBy('expense_category_id')->with('category')->get();
        $expenses = $query->latest('expense_date')->latest('id')->paginate(30)->withQueryString();
        $editing = $request->edit ? Expense::find($request->edit) : null;

        return view('expenses.index', [
            'expenses' => $expenses,
            'total' => $total,
            'byCategory' => $byCategory,
            'categories' => ExpenseCategory::orderBy('name')->get(),
            'methods' => self::METHODS,
            'from' => $from,
            'to' => $to,
            'editing' => $editing,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Expense::create($data + ['created_by' => auth()->id()]);

        return back()->with('success', 'Expense recorded.');
    }

    public function update(Request $request, Expense $expense)
    {
        $data = $this->validated($request);
        if (isset($data['receipt'])) {
            $this->deleteUpload($expense->receipt);
        }
        $expense->update($data);

        return redirect()->route('admin.expenses.index')->with('success', 'Expense updated.');
    }

    public function destroy(Expense $expense)
    {
        $this->deleteUpload($expense->receipt);
        $expense->delete();

        return back()->with('success', 'Expense deleted.');
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:60|unique:expense_categories,name']);
        ExpenseCategory::create($data);

        return back()->with('success', 'Expense category added.');
    }

    public function destroyCategory(ExpenseCategory $category)
    {
        if ($category->expenses()->exists()) {
            return back()->with('error', 'This category has expenses and cannot be deleted.');
        }
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:'.implode(',', array_keys(self::METHODS)),
            'description' => 'nullable|string|max:255',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);
        if ($request->hasFile('receipt')) {
            $data['receipt'] = $this->storeUpload($request->file('receipt'), 'expenses');
        } else {
            unset($data['receipt']);
        }

        return $data;
    }
}
