<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->owner = User::where('type', 'Super Admin')->first();
        $this->actingAs($this->owner);
    }

    private function makeVariant(array $attrs = []): ProductVariant
    {
        $product = Product::create(['name' => 'Test Serum', 'slug' => 'test-serum-'.uniqid()]);

        return $product->variants()->create($attrs + [
            'name' => '30ml', 'sku' => 'T'.uniqid(), 'barcode' => (string) random_int(1e9, 9e9),
            'retail_price' => 1000, 'wholesale_price' => 800, 'cost_price' => 500,
        ]);
    }

    private function purchase(ProductVariant $v, array $lines): Purchase
    {
        $supplier = Supplier::firstOrCreate(['name' => 'Supplier A']);
        $this->post(route('admin.purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => array_map(fn ($l) => ['variant_id' => $v->id] + $l, $lines),
        ])->assertSessionHasNoErrors();

        return Purchase::latest('id')->first();
    }

    public function test_purchase_adds_stock_and_sales_take_earliest_expiry_first(): void
    {
        $v = $this->makeVariant();
        $this->purchase($v, [
            ['quantity' => 10, 'unit_cost' => 500, 'expiry_date' => today()->addYear()->toDateString()],
            ['quantity' => 5, 'unit_cost' => 400, 'expiry_date' => today()->addMonth()->toDateString()],
        ]);
        $this->assertSame(15, $v->fresh()->stock_qty);

        $res = $this->postJson(route('admin.pos.store'), [
            'items' => [['variant_id' => $v->id, 'quantity' => 6, 'unit_price' => 1000]],
            'payment_method' => 'cash', 'amount_tendered' => 6000,
        ])->assertOk()->json();

        $this->assertSame(9, $v->fresh()->stock_qty);
        // 5 from the batch expiring next month (cost 400) + 1 from next year's batch (cost 500)
        $sale = Sale::where('sale_no', $res['sale_no'])->first();
        $this->assertEquals(round((5 * 400 + 500) / 6, 2), (float) $sale->items->first()->unit_cost);
        $this->assertSame(0, StockBatch::where('unit_cost', 400)->value('qty_remaining'));

        // Voiding puts everything back.
        $this->post(route('admin.pos.void', $sale))->assertRedirect();
        $this->assertSame(15, $v->fresh()->stock_qty);
    }

    public function test_cannot_sell_more_than_in_stock(): void
    {
        $v = $this->makeVariant();
        $this->purchase($v, [['quantity' => 2, 'unit_cost' => 500]]);

        $this->postJson(route('admin.pos.store'), [
            'items' => [['variant_id' => $v->id, 'quantity' => 3, 'unit_price' => 1000]],
            'payment_method' => 'card',
        ])->assertStatus(422);
        $this->assertSame(2, $v->fresh()->stock_qty);
    }

    public function test_order_holds_stock_when_confirmed_and_returns_it_when_cancelled(): void
    {
        $v = $this->makeVariant();
        $this->purchase($v, [['quantity' => 10, 'unit_cost' => 500]]);

        $this->post(route('admin.orders.store'), [
            'source' => 'whatsapp', 'customer_name' => 'Dilini', 'customer_phone' => '0771234567',
            'payment_method' => 'cod', 'delivery_fee' => 350,
            'items' => [['variant_id' => $v->id, 'quantity' => 3, 'unit_price' => 1000]],
        ])->assertSessionHasNoErrors();
        $order = Order::latest('id')->first();
        $this->assertSame('pending', $order->status);
        $this->assertSame(10, $v->fresh()->stock_qty, 'pending orders do not hold stock');
        $this->assertEquals(3350, (float) $order->total);

        $this->post(route('admin.orders.status', $order), ['status' => 'confirmed']);
        $this->assertSame(7, $v->fresh()->stock_qty);
        $this->post(route('admin.orders.status', $order), ['status' => 'dispatched']);
        $this->assertSame(7, $v->fresh()->stock_qty, 'moving between held statuses does not deduct twice');

        $this->post(route('admin.orders.status', $order), ['status' => 'cancelled']);
        $this->assertSame(10, $v->fresh()->stock_qty);
        $this->assertFalse($order->fresh()->stock_deducted);
    }

    public function test_wholesale_invoice_and_payments_update_credit_balance(): void
    {
        $v = $this->makeVariant();
        $this->purchase($v, [['quantity' => 20, 'unit_cost' => 500]]);
        $customer = Customer::create(['name' => 'Shop One', 'type' => 'wholesale', 'opening_balance' => 1000]);

        foreach ([5, 5] as $qty) {
            $this->post(route('admin.invoices.store'), [
                'customer_id' => $customer->id, 'invoice_date' => today()->toDateString(),
                'items' => [['variant_id' => $v->id, 'quantity' => $qty, 'unit_price' => 800]],
            ])->assertSessionHasNoErrors();
        }
        $this->assertSame(10, $v->fresh()->stock_qty);
        $this->assertEquals(1000 + 8000, $customer->balance);

        // 5000 pays the first invoice (4000) in full and 1000 off the second.
        $this->post(route('admin.customers.payments', $customer), [
            'amount' => 5000, 'payment_date' => today()->toDateString(), 'method' => 'cash',
        ])->assertSessionHasNoErrors();

        [$first, $second] = Invoice::orderBy('id')->get();
        $this->assertSame('paid', $first->status);
        $this->assertSame('partial', $second->status);
        $this->assertEquals(4000, $customer->fresh()->balance);

        // Void needs payments removed first; a fresh invoice can be voided and returns stock.
        $this->post(route('admin.invoices.store'), [
            'customer_id' => $customer->id, 'invoice_date' => today()->toDateString(),
            'items' => [['variant_id' => $v->id, 'quantity' => 2, 'unit_price' => 800]],
        ]);
        $third = Invoice::latest('id')->first();
        $this->assertSame(8, $v->fresh()->stock_qty);
        $this->post(route('admin.invoices.void', $third));
        $this->assertSame(10, $v->fresh()->stock_qty);
        $this->assertSame('void', $third->fresh()->status);
    }

    public function test_purchase_cannot_be_deleted_after_its_stock_is_sold(): void
    {
        $v = $this->makeVariant();
        $purchase = $this->purchase($v, [['quantity' => 5, 'unit_cost' => 500]]);
        $this->postJson(route('admin.pos.store'), [
            'items' => [['variant_id' => $v->id, 'quantity' => 1, 'unit_price' => 1000]], 'payment_method' => 'card',
        ])->assertOk();

        $this->delete(route('admin.purchases.destroy', $purchase))->assertSessionHas('error');
        $this->assertDatabaseHas('purchases', ['id' => $purchase->id]);
    }

    public function test_staff_only_see_their_areas(): void
    {
        $cashier = User::create(['name' => 'Cash', 'email' => 'c@x.test', 'password' => 'password', 'type' => 'Cashier', 'is_active' => true]);
        $this->actingAs($cashier);

        $this->get(route('admin.pos.index'))->assertOk();
        $this->get(route('admin.products.index'))->assertForbidden();
        $this->get(route('admin.reports.index'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('root'))->assertOk()->assertDontSee('Wholesale owed');
    }

    public function test_switched_off_staff_cannot_log_in(): void
    {
        auth()->logout();
        User::create(['name' => 'Off', 'email' => 'off@x.test', 'password' => 'password', 'type' => 'Cashier', 'is_active' => false]);

        $this->post(route('login.post'), ['email' => 'off@x.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_website_api_shows_only_in_stock_products_and_accepts_orders(): void
    {
        $inStock = $this->makeVariant();
        $this->purchase($inStock, [['quantity' => 3, 'unit_cost' => 500]]);
        $this->makeVariant(); // no stock

        $list = $this->getJson('/api/products')->assertOk()->json('data');
        $this->assertCount(1, $list);
        $this->assertArrayNotHasKey('cost_price', $list[0]);

        $slug = $list[0]['slug'];
        $this->getJson("/api/products/{$slug}")->assertOk()->assertJsonPath('variants.0.price', 1000);

        auth()->logout();
        $this->postJson('/api/orders', [
            'customer_name' => 'Web Buyer', 'customer_phone' => '0771112222', 'shipping_address' => '1 Main St', 'city' => 'Colombo',
            'items' => [['variant_id' => $inStock->id, 'quantity' => 5]],
        ])->assertStatus(422); // more than in stock

        $this->postJson('/api/orders', [
            'customer_name' => 'Web Buyer', 'customer_phone' => '0771112222', 'shipping_address' => '1 Main St', 'city' => 'Colombo',
            'items' => [['variant_id' => $inStock->id, 'quantity' => 2]],
        ])->assertCreated()->assertJsonStructure(['order_no', 'total']);

        $order = Order::latest('id')->first();
        $this->assertSame('website', $order->source);
        $this->assertSame('pending', $order->status);
        $this->assertEquals(2000, (float) $order->subtotal, 'website orders always use the listed price');
    }
}
