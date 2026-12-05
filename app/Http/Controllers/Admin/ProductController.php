<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    use HandlesUploads;

    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request)
    {
        $products = Product::with(['brand', 'category', 'variants'])
            ->when($request->q, function ($q, $s) {
                $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")
                    ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', "%{$s}%")->orWhere('barcode', $s)));
            })
            ->when($request->brand, fn ($q, $b) => $q->where('brand_id', $b))
            ->when($request->category, fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->status === 'hidden', fn ($q) => $q->where('show_on_website', false))
            ->latest()->paginate(20)->withQueryString();

        return view('catalog.products.index', [
            'products' => $products,
            'brands' => Brand::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('catalog.products.form', $this->formData(new Product(['variant_label' => 'Size', 'is_active' => true, 'show_on_website' => true, 'track_expiry' => true])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $product = DB::transaction(function () use ($request, $data) {
            $product = Product::create($data['product']);
            $this->saveImages($request, $product);
            $this->syncVariants($product, $data['variants'], true);

            return $product;
        });

        return redirect()->route('admin.products.show', $product)->with('success', 'Product added.');
    }

    public function show(Product $product)
    {
        $product->load(['brand', 'category', 'images', 'variants.batches' => fn ($q) => $q->inStock()->orderBy('expiry_date')]);
        $movements = \App\Models\StockMovement::with(['variant', 'user'])
            ->whereIn('product_variant_id', $product->variants->pluck('id'))
            ->latest()->limit(30)->get();

        return view('catalog.products.show', compact('product', 'movements'));
    }

    public function edit(Product $product)
    {
        $product->load(['variants', 'images']);

        return view('catalog.products.form', $this->formData($product));
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);

        DB::transaction(function () use ($request, $product, $data) {
            if (isset($data['product']['image'])) {
                $this->deleteUpload($product->image);
            }
            $product->update($data['product']);
            $this->saveImages($request, $product);

            foreach ((array) $request->input('remove_images', []) as $imageId) {
                $image = $product->images()->find($imageId);
                if ($image) {
                    $this->deleteUpload($image->path);
                    $image->delete();
                }
            }

            $this->syncVariants($product, $data['variants'], false);
        });

        return redirect()->route('admin.products.show', $product)->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        // Soft delete keeps sales history intact.
        $product->update(['is_active' => false, 'show_on_website' => false]);
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product removed. Its sales history is kept.');
    }

    /** JSON search used by POS, purchases, orders and invoices. Matches name, SKU or exact barcode. */
    public function search(Request $request)
    {
        $term = trim((string) $request->q);
        $variants = ProductVariant::with('product')
            ->where('is_active', true)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($w) use ($term) {
                    $w->where('barcode', $term)
                        ->orWhere('sku', 'like', "%{$term}%")
                        ->orWhere('name', 'like', "%{$term}%")
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($request->boolean('in_stock'), fn ($q) => $q->where('stock_qty', '>', 0))
            ->limit(20)->get();

        // An exact barcode match goes first so a scanner adds the right item.
        $variants = $variants->sortByDesc(fn ($v) => $v->barcode === $term || $v->sku === $term)->values();

        return response()->json($variants->map->toPickerArray());
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(),
            'categories' => Category::with('parent')->where('is_active', true)->orderBy('name')->get(),
            'lowStockDefault' => (int) Setting::get('low_stock_default', 5),
        ];
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $variantIds = collect($request->input('variants', []))->pluck('id')->filter()->all();

        $request->validate([
            'name' => 'required|string|max:200',
            'brand_id' => 'nullable|exists:brands,id',
            'category_id' => 'nullable|exists:categories,id',
            'variant_label' => 'required|string|max:30',
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string',
            'image' => $this->imageRule(4096),
            'gallery' => 'nullable|array|max:12',
            'gallery.*' => $this->imageRule(4096),
            'variants' => 'required|array|min:1',
            'variants.*.id' => ['nullable', Rule::exists('product_variants', 'id')->where('product_id', $product?->id ?? 0)],
            'variants.*.name' => 'required|string|max:100',
            'variants.*.sku' => 'nullable|string|max:64|distinct',
            'variants.*.barcode' => 'nullable|string|max:64|distinct',
            'variants.*.retail_price' => 'required|numeric|min:0',
            'variants.*.wholesale_price' => 'nullable|numeric|min:0',
            'variants.*.low_stock_threshold' => 'nullable|integer|min:0',
            'variants.*.opening_qty' => 'nullable|integer|min:0',
            'variants.*.opening_cost' => 'nullable|numeric|min:0',
            'variants.*.opening_expiry' => 'nullable|date',
        ], [
            'variants.required' => 'Add at least one size / shade.',
            'variants.*.name.required' => 'Each size / shade needs a name.',
            'variants.*.retail_price.required' => 'Each size / shade needs a retail price.',
        ]);

        // SKU / barcode must be unique across other products' variants.
        foreach ($request->input('variants', []) as $i => $v) {
            foreach (['sku', 'barcode'] as $field) {
                if (! empty($v[$field])) {
                    $taken = ProductVariant::withTrashed()->where($field, $v[$field])
                        ->when(! empty($v['id']), fn ($q) => $q->whereKeyNot($v['id']))->exists();
                    if ($taken) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            "variants.$i.$field" => strtoupper($field)." {$v[$field]} is already used by another product.",
                        ]);
                    }
                }
            }
        }

        $productData = $request->only(['name', 'brand_id', 'category_id', 'variant_label', 'short_description', 'description']);
        $productData['is_active'] = $request->boolean('is_active');
        $productData['show_on_website'] = $request->boolean('show_on_website');
        $productData['is_featured'] = $request->boolean('is_featured');
        $productData['track_expiry'] = $request->boolean('track_expiry');
        if (! $product || $product->name !== $productData['name']) {
            $slug = Str::slug($productData['name']);
            $productData['slug'] = Product::withTrashed()->where('slug', $slug)->when($product, fn ($q) => $q->whereKeyNot($product->id))->exists()
                ? $slug.'-'.Str::lower(Str::random(5)) : $slug;
        }
        if ($request->hasFile('image')) {
            $productData['image'] = $this->storeUpload($request->file('image'), 'products');
        }

        return ['product' => $productData, 'variants' => $request->input('variants')];
    }

    private function saveImages(Request $request, Product $product): void
    {
        $sort = (int) $product->images()->max('sort_order');
        foreach ((array) $request->file('gallery', []) as $file) {
            ProductImage::create([
                'product_id' => $product->id,
                'path' => $this->storeUpload($file, 'products'),
                'sort_order' => ++$sort,
            ]);
        }
        // Use the first gallery photo as the main photo if none was given.
        if (! $product->image && $first = $product->images()->first()) {
            $product->update(['image' => $first->path]);
        }
    }

    private function syncVariants(Product $product, array $rows, bool $isNew): void
    {
        $keep = [];
        $lowDefault = (int) Setting::get('low_stock_default', 5);

        foreach (array_values($rows) as $i => $row) {
            $attrs = [
                'name' => $row['name'],
                'barcode' => $row['barcode'] ?: null,
                'retail_price' => $row['retail_price'],
                'wholesale_price' => $row['wholesale_price'] ?: $row['retail_price'],
                'low_stock_threshold' => $row['low_stock_threshold'] ?? $lowDefault,
                'is_active' => (bool) ($row['is_active'] ?? true),
            ];

            if (! empty($row['id'])) {
                $variant = $product->variants()->find($row['id']);
                $variant->update($attrs + ['sku' => $row['sku'] ?: $variant->sku]);
            } else {
                $variant = $product->variants()->create($attrs + [
                    'sku' => $row['sku'] ?: 'RT'.str_pad((string) $product->id, 4, '0', STR_PAD_LEFT).'-'.($i + 1).Str::upper(Str::random(2)),
                    'cost_price' => $row['opening_cost'] ?? 0,
                ]);

                if (! empty($row['opening_qty'])) {
                    $this->inventory->receive($variant, (int) $row['opening_qty'], (float) ($row['opening_cost'] ?? 0),
                        'adjustment', null, ['expiry_date' => $row['opening_expiry'] ?? null], 'Opening stock');
                }
            }
            $keep[] = $variant->id;
        }

        if (! $isNew) {
            // Removed rows: soft delete (keeps history). Stock on them is left as-is in reports.
            $product->variants()->whereNotIn('id', $keep)->get()->each->delete();
        }
    }
}
