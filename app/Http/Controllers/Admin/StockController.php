<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request)
    {
        $variants = ProductVariant::with(['product.brand', 'product.category'])
            ->whereHas('product')
            ->when($request->q, function ($q, $s) {
                $q->where(fn ($w) => $w->where('sku', 'like', "%{$s}%")->orWhere('barcode', $s)
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$s}%")));
            })
            ->when($request->brand, fn ($q, $b) => $q->whereHas('product', fn ($p) => $p->where('brand_id', $b)))
            ->when($request->category, fn ($q, $c) => $q->whereHas('product', fn ($p) => $p->where('category_id', $c)))
            ->when($request->filter === 'low', fn ($q) => $q->lowStock()->where('stock_qty', '>', 0))
            ->when($request->filter === 'out', fn ($q) => $q->where('stock_qty', '<=', 0))
            ->when($request->filter === 'in', fn ($q) => $q->where('stock_qty', '>', 0))
            ->orderBy(\Illuminate\Support\Facades\DB::table('products')->select('name')->whereColumn('products.id', 'product_variants.product_id')->limit(1))
            ->paginate(30)->withQueryString();

        $summary = [
            'items' => ProductVariant::whereHas('product')->where('stock_qty', '>', 0)->count(),
            'units' => (int) ProductVariant::whereHas('product')->sum('stock_qty'),
            'cost_value' => (float) StockBatch::inStock()->selectRaw('SUM(qty_remaining * unit_cost) v')->value('v'),
            'retail_value' => (float) ProductVariant::whereHas('product')->where('stock_qty', '>', 0)->selectRaw('SUM(stock_qty * retail_price) v')->value('v'),
            'low' => ProductVariant::whereHas('product')->where('is_active', true)->lowStock()->count(),
            'expiring' => StockBatch::expiringWithin((int) Setting::get('expiry_alert_days', 60))->count(),
        ];

        return view('stock.index', [
            'variants' => $variants,
            'summary' => $summary,
            'brands' => Brand::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function lowStock()
    {
        $variants = ProductVariant::with('product.brand')->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->where('is_active', true)->lowStock()->orderBy('stock_qty')->paginate(50);

        return view('stock.low', compact('variants'));
    }

    public function expiry(Request $request)
    {
        $days = (int) ($request->days ?: Setting::get('expiry_alert_days', 60));
        $batches = StockBatch::with('variant.product')->expiringWithin($days)->orderBy('expiry_date')->paginate(50)->withQueryString();

        return view('stock.expiry', compact('batches', 'days'));
    }

    public function movements(Request $request)
    {
        $movements = StockMovement::with(['variant.product', 'user', 'batch'])
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->variant, fn ($q, $v) => $q->where('product_variant_id', $v))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest()->paginate(40)->withQueryString();

        return view('stock.movements', ['movements' => $movements, 'types' => StockMovement::TYPES]);
    }

    public function adjustForm(Request $request)
    {
        $variant = $request->variant ? ProductVariant::with('product')->find($request->variant) : null;

        return view('stock.adjust', compact('variant'));
    }

    public function adjust(Request $request)
    {
        $data = $request->validate([
            'variant_id' => 'required|exists:product_variants,id',
            'direction' => 'required|in:add,remove',
            'quantity' => 'required|integer|min:1',
            'reason' => 'required|string|max:60',
            'note' => 'nullable|string|max:200',
            'expiry_date' => 'nullable|date',
            'batch_no' => 'nullable|string|max:60',
        ]);

        $variant = ProductVariant::findOrFail($data['variant_id']);
        $change = $data['direction'] === 'add' ? $data['quantity'] : -$data['quantity'];
        $note = trim($data['reason'].($data['note'] ? ': '.$data['note'] : ''));

        $this->inventory->adjust($variant, $change, $note, $data['expiry_date'] ?? null, $data['batch_no'] ?? null);

        return redirect()->route('admin.stock.index')->with('success', "Stock for {$variant->full_name} adjusted by {$change}.");
    }
}
