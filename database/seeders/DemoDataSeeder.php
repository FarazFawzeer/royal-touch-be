<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\DocumentNumber;
use App\Services\InventoryService;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Sample data for trying the system out. Uses the real services, so stock, costs and
 * balances all add up. Run on an empty database:  php artisan migrate:fresh --seed && php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $inventory = app(InventoryService::class);
        $orders = app(OrderService::class);
        $owner = User::where('type', 'Super Admin')->first();
        auth()->setUser($owner);
        mt_srand(42);
        $base = now()->copy(); // real "now"; setTestNow below moves the clock back for history

        $this->staff();

        // ---- Catalogue -------------------------------------------------------------
        $cats = [];
        foreach (['Skin Care' => ['Serums', 'Moisturisers', 'Cleansers', 'Sunscreen'], 'Makeup' => ['Lipstick', 'Foundation', 'Eyes'], 'Hair Care' => ['Shampoo', 'Hair Oil'], 'Fragrance' => []] as $parent => $children) {
            $p = Category::create(['name' => $parent, 'slug' => Str::slug($parent)]);
            $cats[$parent] = $p;
            foreach ($children as $child) {
                $cats[$child] = Category::create(['name' => $child, 'slug' => Str::slug($child), 'parent_id' => $p->id]);
            }
        }
        $brands = [];
        foreach (['CeraVe', 'The Ordinary', 'Maybelline', 'L\'Oréal', 'Nivea', 'Garnier', 'Neutrogena', 'Himalaya'] as $b) {
            $brands[$b] = Brand::create(['name' => $b, 'slug' => Str::slug($b)]);
        }

        $catalogue = [
            ['Hydrating Facial Cleanser', 'CeraVe', 'Cleansers', 'Size', [['236ml', 4200, 3600, 2900], ['473ml', 6900, 6000, 4800]]],
            ['Moisturising Cream', 'CeraVe', 'Moisturisers', 'Size', [['50ml', 3900, 3300, 2600], ['340g', 7800, 6800, 5400]]],
            ['Niacinamide 10% + Zinc 1%', 'The Ordinary', 'Serums', 'Size', [['30ml', 3500, 3000, 2300]]],
            ['Hyaluronic Acid 2% + B5', 'The Ordinary', 'Serums', 'Size', [['30ml', 3700, 3150, 2450]]],
            ['SuperStay Matte Ink Lipstick', 'Maybelline', 'Lipstick', 'Shade', [['Lover', 2650, 2200, 1650], ['Pioneer', 2650, 2200, 1650], ['Seductress', 2650, 2200, 1650]]],
            ['Fit Me Matte Foundation', 'Maybelline', 'Foundation', 'Shade', [['115 Ivory', 3400, 2900, 2200], ['128 Warm Nude', 3400, 2900, 2200], ['220 Natural Beige', 3400, 2900, 2200]]],
            ['Lash Sensational Mascara', 'Maybelline', 'Eyes', 'Size', [['Standard', 2950, 2500, 1900]]],
            ['Revitalift Hyaluronic Serum', 'L\'Oréal', 'Serums', 'Size', [['30ml', 5200, 4500, 3500]]],
            ['Elseve Extraordinary Oil', 'L\'Oréal', 'Hair Oil', 'Size', [['100ml', 2900, 2450, 1850]]],
            ['Soft Moisturising Cream', 'Nivea', 'Moisturisers', 'Size', [['100ml', 1450, 1200, 900], ['200ml', 2350, 2000, 1500]]],
            ['Sun Protect SPF 50', 'Nivea', 'Sunscreen', 'Size', [['75ml', 2800, 2400, 1800]]],
            ['Micellar Cleansing Water', 'Garnier', 'Cleansers', 'Size', [['125ml', 1250, 1050, 780], ['400ml', 2900, 2450, 1850]]],
            ['Bright Complete Vitamin C Serum', 'Garnier', 'Serums', 'Size', [['30ml', 2400, 2000, 1500]]],
            ['Ultra Sheer Sunscreen SPF 50+', 'Neutrogena', 'Sunscreen', 'Size', [['88ml', 4600, 3950, 3000]]],
            ['Anti-Hair Fall Shampoo', 'Himalaya', 'Shampoo', 'Size', [['200ml', 1350, 1100, 820], ['400ml', 2400, 2000, 1500]]],
            ['Purifying Neem Face Wash', 'Himalaya', 'Cleansers', 'Size', [['100ml', 950, 800, 580]]],
        ];

        $variants = [];
        $n = 0;
        foreach ($catalogue as [$name, $brand, $cat, $label, $sizes]) {
            $product = Product::create([
                'name' => $name, 'slug' => Str::slug($brand.' '.$name), 'brand_id' => $brands[$brand]->id,
                'category_id' => $cats[$cat]->id, 'variant_label' => $label, 'is_featured' => $n % 5 === 0,
                'short_description' => "{$brand} {$name} — 100% original.",
                'description' => "Genuine {$brand} product imported by Royal Touch Cosmetics.\n\nHow to use: apply as directed on the pack.",
            ]);
            foreach ($sizes as $i => [$vname, $retail, $wholesale, $cost]) {
                $n++;
                $variants[] = ProductVariant::create([
                    'product_id' => $product->id, 'name' => $vname, 'sku' => 'RT'.str_pad((string) $n, 4, '0', STR_PAD_LEFT),
                    'barcode' => '479'.str_pad((string) (1000000000 + $n * 7919), 10, '0', STR_PAD_LEFT),
                    'retail_price' => $retail, 'wholesale_price' => $wholesale, 'cost_price' => $cost,
                    'low_stock_threshold' => 5,
                ]);
            }
        }

        // ---- Suppliers & purchases (stock in) ---------------------------------------
        $suppliers = collect([
            ['Lanka Beauty Imports (Pvt) Ltd', 'Nimal Perera', '0112 345 678'],
            ['Colombo Cosmetics Distributors', 'Fathima Rizwan', '0773 456 789'],
            ['Global Brands Trading', 'Kevin Fernando', '0714 567 890'],
        ])->map(fn ($s) => Supplier::create(['name' => $s[0], 'contact_person' => $s[1], 'phone' => $s[2]]));

        foreach ([40, 25, 12] as $k => $daysAgo) {
            Carbon::setTestNow($base->copy()->subDays($daysAgo)->setTime(11, 0));
            $chunk = collect($variants)->shuffle()->take(12);
            $purchase = Purchase::create([
                'reference' => DocumentNumber::next(Purchase::class, 'reference', 'PO'),
                'supplier_id' => $suppliers[$k]->id, 'purchase_date' => today(), 'supplier_invoice_no' => 'SI-'.(5100 + $k),
                'created_by' => $owner->id,
            ]);
            $subtotal = 0;
            foreach ($chunk as $j => $v) {
                $qty = mt_rand(10, 40);
                // A few batches expire soon so the expiry alerts have something to show.
                $expiry = $j < 2 ? today()->addDays(mt_rand(-5, 45)) : today()->addMonths(mt_rand(10, 30));
                $item = $purchase->items()->create([
                    'product_variant_id' => $v->id, 'quantity' => $qty, 'unit_cost' => $v->cost_price,
                    'expiry_date' => $expiry, 'batch_no' => 'B'.mt_rand(1000, 9999), 'line_total' => $qty * $v->cost_price,
                ]);
                $inventory->receive($v->fresh(), $qty, (float) $v->cost_price, 'purchase', $purchase,
                    ['purchase_item_id' => $item->id, 'expiry_date' => $expiry, 'batch_no' => $item->batch_no]);
                $subtotal += $item->line_total;
            }
            $paid = $k === 2 ? round($subtotal / 2, -2) : $subtotal;
            $purchase->update(['subtotal' => $subtotal, 'total' => $subtotal, 'paid_amount' => $paid]);
            $purchase->payments()->create(['supplier_id' => $purchase->supplier_id, 'payment_date' => today(), 'amount' => $paid, 'method' => 'bank_transfer']);
        }
        // Make sure every variant has some stock, with one left low.
        foreach ($variants as $i => $v) {
            $v->refresh();
            if ($v->stock_qty === 0) {
                Carbon::setTestNow($base->copy()->subDays(40));
                $inventory->receive($v, $i % 7 === 0 ? 3 : 15, (float) $v->cost_price, 'adjustment', null,
                    ['expiry_date' => today()->addYear()], 'Opening stock');
            }
        }

        // ---- Customers ---------------------------------------------------------------
        $wholesale = collect([
            ['Glow Beauty Salon', 'Shanika Silva', '0771 112 233', 'Kandy', 150000],
            ['Pretty Face Cosmetics', 'Ruwan Jayasinghe', '0762 223 344', 'Galle', 100000],
            ['Lotus Pharmacy', 'Dr. Ahamed', '0753 334 455', 'Negombo', 0],
        ])->map(fn ($c) => Customer::create(['business_name' => $c[0], 'name' => $c[1], 'phone' => $c[2], 'city' => $c[3], 'type' => 'wholesale', 'credit_limit' => $c[4]]));

        $people = [['Dilini Perera', 'Colombo 05'], ['Ayesha Nazeer', 'Dehiwala'], ['Tharushi Wickrama', 'Kurunegala'], ['Sajith Kumara', 'Matara'],
            ['Nadeesha Fernando', 'Moratuwa'], ['Hiruni Senanayake', 'Kandy'], ['Fathima Zahra', 'Kalmunai'], ['Ishara Madushani', 'Gampaha']];

        // ---- Daily activity over the last 30 days --------------------------------------
        $sources = ['whatsapp', 'whatsapp', 'facebook', 'instagram', 'website', 'website', 'tiktok', 'phone'];
        for ($day = 29; $day >= 0; $day--) {
            // Online orders
            for ($k = 0; $k < mt_rand(1, 3); $k++) {
                Carbon::setTestNow($base->copy()->startOfDay()->subDays($day)->addHours(mt_rand(9, 20))->addMinutes(mt_rand(0, 59)));
                [$name, $city] = $people[array_rand($people)];
                $items = collect($variants)->filter(fn ($v) => $v->fresh()->stock_qty > 3)->random(mt_rand(1, 3))
                    ->map(fn ($v) => ['variant_id' => $v->id, 'quantity' => mt_rand(1, 2), 'unit_price' => (float) $v->retail_price])->values()->all();
                $status = $day > 5 ? collect(['delivered', 'delivered', 'delivered', 'delivered', 'cancelled', 'returned'])->random()
                    : collect(['pending', 'confirmed', 'packed', 'dispatched', 'delivered'])->random();
                $order = $orders->create([
                    'source' => $sources[array_rand($sources)], 'customer_name' => $name,
                    'customer_phone' => '07'.mt_rand(0, 8).' '.mt_rand(100, 999).' '.mt_rand(1000, 9999),
                    'shipping_address' => mt_rand(10, 250).', Temple Road', 'city' => $city, 'payment_method' => mt_rand(0, 4) ? 'cod' : 'bank_transfer',
                    'delivery_fee' => 350, 'items' => $items,
                ], $owner->id);
                foreach (['confirmed', 'packed', 'dispatched', 'delivered'] as $step) {
                    if ($status === 'pending' || $status === 'cancelled' && $step !== 'confirmed') {
                        break;
                    }
                    $orders->changeStatus($order, $step, null, $owner->id);
                    if ($step === 'dispatched') {
                        $order->update(['courier' => collect(['Domex', 'Koombiyo', 'Pronto'])->random(), 'tracking_no' => 'WB'.mt_rand(100000, 999999)]);
                    }
                    if ($step === $status) {
                        break;
                    }
                }
                if (in_array($status, ['cancelled', 'returned'])) {
                    $orders->changeStatus($order, $status, $status === 'returned' ? 'Customer refused delivery' : 'Customer cancelled', $owner->id);
                }
                if ($status === 'delivered' && $order->payment_method === 'cod' && $day > 3) {
                    $orders->markCodReceived($order, (float) $order->total, $owner->id);
                }
            }

            // Shop sales
            for ($k = 0; $k < mt_rand(2, 5); $k++) {
                Carbon::setTestNow($base->copy()->startOfDay()->subDays($day)->addHours(mt_rand(9, 19))->addMinutes(mt_rand(0, 59)));
                $lines = collect($variants)->filter(fn ($v) => $v->fresh()->stock_qty > 2)->random(mt_rand(1, 3));
                $sale = Sale::create(['sale_no' => DocumentNumber::next(Sale::class, 'sale_no', 'RC'), 'payment_method' => mt_rand(0, 3) ? 'cash' : 'card', 'cashier_id' => $owner->id]);
                $total = 0;
                foreach ($lines as $v) {
                    $v = $v->fresh(['product']);
                    $cost = $inventory->deduct($v, 1, 'pos_sale', $sale, "Receipt {$sale->sale_no}");
                    $sale->items()->create(['product_variant_id' => $v->id, 'product_name' => $v->product->name, 'variant_name' => $v->name,
                        'quantity' => 1, 'unit_price' => $v->retail_price, 'unit_cost' => $cost, 'line_total' => $v->retail_price]);
                    $total += $v->retail_price;
                }
                $tendered = $sale->payment_method === 'cash' ? ceil($total / 500) * 500 : $total;
                $sale->update(['subtotal' => $total, 'total' => $total, 'amount_tendered' => $tendered, 'change_due' => $tendered - $total]);
            }

            // Wholesale invoice every 6 days
            if ($day % 6 === 0) {
                Carbon::setTestNow($base->copy()->startOfDay()->subDays($day)->addHours(14));
                $customer = $wholesale[($day / 6) % 3];
                $invoice = Invoice::create(['invoice_no' => DocumentNumber::next(Invoice::class, 'invoice_no', 'INV'), 'customer_id' => $customer->id,
                    'invoice_date' => today(), 'due_date' => today()->addDays(30), 'created_by' => $owner->id]);
                $total = 0;
                foreach (collect($variants)->filter(fn ($v) => $v->fresh()->stock_qty > 8)->random(3) as $v) {
                    $v = $v->fresh(['product']);
                    $qty = mt_rand(3, 6);
                    $cost = $inventory->deduct($v, $qty, 'wholesale', $invoice, "Invoice {$invoice->invoice_no}");
                    $invoice->items()->create(['product_variant_id' => $v->id, 'product_name' => $v->product->name, 'variant_name' => $v->name,
                        'quantity' => $qty, 'unit_price' => $v->wholesale_price, 'unit_cost' => $cost, 'line_total' => $qty * $v->wholesale_price]);
                    $total += $qty * $v->wholesale_price;
                }
                $invoice->update(['subtotal' => $total, 'total' => $total]);
                if ($day > 10) {
                    CustomerPayment::create(['customer_id' => $customer->id, 'invoice_id' => $invoice->id, 'payment_date' => today()->addDays(5),
                        'amount' => $day > 20 ? $total : round($total / 2, -2), 'method' => 'bank_transfer', 'created_by' => $owner->id]);
                }
                $invoice->refreshPaymentStatus();
            }
        }

        // ---- Expenses ------------------------------------------------------------------
        $ec = ExpenseCategory::pluck('id', 'name');
        Carbon::setTestNow();
        $start = now()->startOfMonth();
        foreach ([['Rent', 45000, 'Shop rent'], ['Salaries', 60000, 'Staff salaries'], ['Electricity & water', 8200, 'CEB bill'], ['Internet & phone', 3500, 'Fibre + mobile'],
            ['Advertising & social media', 15000, 'Facebook & Instagram ads'], ['Packaging', 6500, 'Boxes and bubble wrap']] as $i => [$cat, $amount, $desc]) {
            Expense::create(['expense_category_id' => $ec[$cat], 'expense_date' => $start->copy()->addDays(min($i, now()->day - 1)),
                'amount' => $amount, 'payment_method' => 'bank_transfer', 'description' => $desc, 'created_by' => $owner->id]);
        }
        for ($d = 1; $d <= 8; $d++) {
            Expense::create(['expense_category_id' => $ec['Delivery & courier'], 'expense_date' => now()->subDays($d * 3),
                'amount' => mt_rand(8, 25) * 100, 'payment_method' => 'cash', 'description' => 'Courier pickup charges', 'created_by' => $owner->id]);
        }
    }

    private function staff(): void
    {
        foreach ([['Sanduni', 'cashier@example.com', 'Cashier'], ['Kasun', 'stock@example.com', 'Stock Keeper'], ['Hashini', 'orders@example.com', 'Order Handler']] as [$name, $email, $type]) {
            User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'password', 'type' => $type, 'is_active' => true]);
        }
    }
}
