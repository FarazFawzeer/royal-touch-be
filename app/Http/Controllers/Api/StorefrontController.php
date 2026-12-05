<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Read-only catalogue + order intake for the customer website.
 * Only active, published, in-stock products are returned. Cost and wholesale prices are never exposed.
 */
class StorefrontController extends Controller
{
    public function settings()
    {
        return [
            'business_name' => Setting::get('business_name'),
            'phone' => Setting::get('business_phone'),
            'email' => Setting::get('business_email'),
            'address' => Setting::get('business_address'),
            'whatsapp_number' => preg_replace('/\D/', '', (string) Setting::get('whatsapp_number')),
            'currency_symbol' => Setting::get('currency_symbol'),
            'delivery_fee' => (float) Setting::get('default_delivery_fee'),
            'logo' => Setting::get('logo') ? asset(Setting::get('logo')) : null,
            'logo_webp' => webp_url(Setting::get('logo')),
        ];
    }

    public function brands()
    {
        return Brand::where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->availableOnline()])
            ->orderBy('name')->get()
            ->filter(fn ($b) => $b->products_count > 0)->values()
            ->map(fn ($b) => ['id' => $b->id, 'name' => $b->name, 'slug' => $b->slug, 'logo' => $b->logo ? asset($b->logo) : null, 'logo_webp' => webp_url($b->logo), 'products' => $b->products_count]);
    }

    public function categories()
    {
        return Category::where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->availableOnline()])
            ->orderBy('name')->get()
            ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug, 'parent_id' => $c->parent_id, 'image' => $c->image ? asset($c->image) : null, 'image_webp' => webp_url($c->image), 'products' => $c->products_count]);
    }

    /** GET /api/products?search=&brand=slug&category=slug&min_price=&max_price=&sort=newest|price_asc|price_desc|name&featured=1 */
    public function products(Request $request)
    {
        $products = Product::availableOnline()
            ->with(['brand', 'category', 'variants' => fn ($q) => $q->where('is_active', true)->where('stock_qty', '>', 0)])
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%{$s}%"))))
            ->when($request->brand, fn ($q, $s) => $q->whereHas('brand', fn ($b) => $b->where('slug', $s)))
            ->when($request->category, fn ($q, $s) => $q->whereHas('category', fn ($c) => $c->where('slug', $s)->orWhereHas('parent', fn ($p) => $p->where('slug', $s))))
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true))
            ->when($request->min_price, fn ($q, $p) => $q->whereHas('variants', fn ($v) => $v->where('stock_qty', '>', 0)->where('retail_price', '>=', $p)))
            ->when($request->max_price, fn ($q, $p) => $q->whereHas('variants', fn ($v) => $v->where('stock_qty', '>', 0)->where('retail_price', '<=', $p)));

        $minPrice = ProductVariant::select('retail_price')->whereColumn('product_id', 'products.id')->where('stock_qty', '>', 0)->orderBy('retail_price')->limit(1);
        match ($request->sort) {
            'price_asc' => $products->orderBy($minPrice),
            'price_desc' => $products->orderByDesc($minPrice),
            'name' => $products->orderBy('name'),
            default => $products->latest(),
        };

        return $products->paginate(max(1, min((int) $request->get('per_page', 24), 60)))
            ->through(fn ($p) => $this->productSummary($p));
    }

    public function product(string $slug)
    {
        $product = Product::availableOnline()->where('slug', $slug)
            ->with(['brand', 'category', 'images', 'variants' => fn ($q) => $q->where('is_active', true)->where('stock_qty', '>', 0)])
            ->firstOrFail();

        $gallery = collect([$product->image])->filter()->merge($product->images->pluck('path'))->unique()->values();

        return $this->productSummary($product) + [
            'description' => $product->description,
            'images' => $gallery->map(fn ($i) => asset($i))->values(),
            // Same pictures as WebP (smaller, faster); null where no WebP copy exists.
            'images_webp' => $gallery->map(fn ($i) => webp_url($i))->values(),
            'variant_label' => $product->variant_label,
            'variants' => $product->variants->map(fn ($v) => [
                'id' => $v->id,
                'name' => $v->name,
                'sku' => $v->sku,
                'price' => (float) $v->retail_price,
                'in_stock' => $v->stock_qty > 0,
                'max_qty' => min($v->stock_qty, 20),
            ]),
        ];
    }

    /** POST /api/orders — website order form. Lands in the admin panel as a pending order. */
    public function placeOrder(Request $request, OrderService $orders)
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ]{9,15}$/'],
            'customer_email' => 'nullable|email|max:150',
            'shipping_address' => 'required|string|max:500',
            'city' => 'required|string|max:80',
            'customer_note' => 'nullable|string|max:1000',
            'payment_method' => ['nullable', Rule::in(['cod', 'bank_transfer'])],
            'items' => 'required|array|min:1|max:30',
            'items.*.variant_id' => 'required|integer|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1|max:50',
        ]);

        // The same item listed twice counts as one line, so the stock check sees the real total.
        $data['items'] = collect($data['items'])->groupBy('variant_id')
            ->map(fn ($rows, $id) => ['variant_id' => (int) $id, 'quantity' => (int) $rows->sum('quantity')])
            ->values()->all();

        // Only sellable variants, and not more than is in stock.
        foreach ($data['items'] as $i => $item) {
            $variant = ProductVariant::with('product')->find($item['variant_id']);
            if (! $variant->is_active || ! $variant->product?->is_active || ! $variant->product->show_on_website) {
                return response()->json(['message' => 'A product in your cart is no longer available.', 'errors' => ["items.$i" => ['Not available']]], 422);
            }
            if ($variant->stock_qty < $item['quantity']) {
                return response()->json(['message' => "Only {$variant->stock_qty} of {$variant->full_name} left in stock.", 'errors' => ["items.$i.quantity" => ["Only {$variant->stock_qty} left"]]], 422);
            }
        }

        $order = $orders->create($data + [
            'source' => 'website',
            'payment_method' => $data['payment_method'] ?? 'cod',
            'delivery_fee' => (float) Setting::get('default_delivery_fee', 0),
            'use_listed_prices' => true,
        ]);

        return response()->json([
            'success' => true,
            'order_no' => $order->order_no,
            'total' => (float) $order->total,
            'message' => 'Thank you! Your order has been received. We will call you to confirm.',
        ], 201);
    }

    private function productSummary(Product $p): array
    {
        $prices = $p->variants->pluck('retail_price')->map(fn ($v) => (float) $v);

        return [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'brand' => $p->brand ? ['name' => $p->brand->name, 'slug' => $p->brand->slug] : null,
            'category' => $p->category ? ['name' => $p->category->name, 'slug' => $p->category->slug] : null,
            'short_description' => $p->short_description,
            'image' => $p->image ? asset($p->image) : null,
            'image_webp' => webp_url($p->image),
            'price_from' => $prices->min(),
            'price_to' => $prices->max(),
            'is_featured' => $p->is_featured,
            'variant_count' => $p->variants->count(),
        ];
    }
}
