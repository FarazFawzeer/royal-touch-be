<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every admin page opens without errors, with demo data loaded. */
class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_renders(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoDataSeeder::class);
        $this->actingAs(User::where('type', 'Super Admin')->first());

        $q = ['from' => now()->subDays(30)->toDateString(), 'to' => now()->toDateString()];
        $urls = [
            route('root'),
            route('admin.products.index'), route('admin.products.create'),
            route('admin.products.show', Product::first()), route('admin.products.edit', Product::first()),
            route('admin.brands.index'), route('admin.categories.index'),
            route('admin.suppliers.index'), route('admin.suppliers.create'), route('admin.suppliers.show', Supplier::first()),
            route('admin.purchases.index'), route('admin.purchases.create'), route('admin.purchases.show', Purchase::first()),
            route('admin.stock.index'), route('admin.stock.low'), route('admin.stock.expiry'), route('admin.stock.movements'), route('admin.stock.adjust'),
            route('admin.orders.index'), route('admin.orders.create'), route('admin.orders.show', Order::first()),
            route('admin.orders.slip', Order::first()), route('admin.orders.index', ['status' => 'pending']),
            route('admin.customers.index'), route('admin.customers.create'), route('admin.customers.show', Customer::first()),
            route('admin.invoices.index'), route('admin.invoices.create'), route('admin.invoices.show', Invoice::first()),
            route('admin.payments.index'),
            route('admin.pos.index'), route('admin.pos.sales'), route('admin.pos.receipt', Sale::first()),
            route('admin.expenses.index'),
            route('admin.reports.index', $q),
            route('admin.users.index'), route('admin.users.create'),
            route('admin.settings.edit'), route('admin.profile.edit'),
            route('admin.variants.search', ['q' => 'serum']),
        ];
        foreach (array_keys(ReportService::REPORTS) as $type) {
            $urls[] = route('admin.reports.show', [$type] + $q);
        }

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }

        $pending = Order::where('status', 'pending')->first();
        if ($pending) {
            $this->get(route('admin.orders.edit', $pending))->assertOk();
        }
    }

    public function test_exports_download(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoDataSeeder::class);
        $this->actingAs(User::where('type', 'Super Admin')->first());

        $this->get(route('admin.reports.export', ['profit', 'xlsx']))->assertOk()->assertDownload();
        $this->get(route('admin.reports.export', ['stock', 'pdf']))->assertOk();
        $this->get(route('admin.invoices.pdf', Invoice::first()))->assertOk();
    }
}
