<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\StockBatch;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Builds every report as a table: title, headings, rows, and summary lines.
 * The same table is shown on screen and exported to Excel or PDF.
 *
 * Revenue counted:
 *  - Shop sales (POS): completed receipts
 *  - Online orders: confirmed, packed, dispatched or delivered (not pending, cancelled or returned);
 *    revenue is items minus discount, delivery fees are shown separately
 *  - Wholesale: invoices that are not void
 */
class ReportService
{
    public const REPORTS = [
        'sales' => 'Sales by day',
        'profit' => 'Profit & loss',
        'products' => 'Top selling products',
        'stock' => 'Stock value',
        'dues' => 'Payments due',
        'expiry' => 'Expiring stock',
        'expenses' => 'Expenses by category',
    ];

    public function build(string $type, Carbon $from, Carbon $to): array
    {
        return match ($type) {
            'sales' => $this->sales($from, $to),
            'profit' => $this->profit($from, $to),
            'products' => $this->topProducts($from, $to),
            'stock' => $this->stockValue(),
            'dues' => $this->paymentsDue(),
            'expiry' => $this->expiring(),
            'expenses' => $this->expenses($from, $to),
            default => abort(404),
        };
    }

    /** Revenue and cost of goods per channel for a period. */
    public function channelTotals(Carbon $from, Carbon $to): array
    {
        [$f, $t] = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];

        $pos = DB::table('sales')->where('status', 'completed')->whereBetween('created_at', [$f, $t])
            ->selectRaw('COUNT(*) n, COALESCE(SUM(total),0) revenue')->first();
        $posCost = DB::table('sale_items')->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')->whereBetween('sales.created_at', [$f, $t])
            ->sum(DB::raw('sale_items.quantity * sale_items.unit_cost'));

        $orders = DB::table('orders')->whereIn('status', Order::STOCK_HELD)->whereBetween('created_at', [$f, $t])
            ->selectRaw('COUNT(*) n, COALESCE(SUM(subtotal - discount),0) revenue, COALESCE(SUM(delivery_fee),0) delivery')->first();
        $orderCost = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', Order::STOCK_HELD)->whereBetween('orders.created_at', [$f, $t])
            ->sum(DB::raw('order_items.quantity * order_items.unit_cost'));

        $wholesale = DB::table('invoices')->where('status', '!=', 'void')->whereBetween('invoice_date', [$f->toDateString(), $t->toDateString()])
            ->selectRaw('COUNT(*) n, COALESCE(SUM(total),0) revenue')->first();
        $wholesaleCost = DB::table('invoice_items')->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoices.status', '!=', 'void')->whereBetween('invoices.invoice_date', [$f->toDateString(), $t->toDateString()])
            ->sum(DB::raw('invoice_items.quantity * invoice_items.unit_cost'));

        return [
            'pos' => ['label' => 'Shop sales (POS)', 'count' => (int) $pos->n, 'revenue' => (float) $pos->revenue, 'cost' => (float) $posCost],
            'orders' => ['label' => 'Online orders', 'count' => (int) $orders->n, 'revenue' => (float) $orders->revenue, 'cost' => (float) $orderCost, 'delivery' => (float) $orders->delivery],
            'wholesale' => ['label' => 'Wholesale invoices', 'count' => (int) $wholesale->n, 'revenue' => (float) $wholesale->revenue, 'cost' => (float) $wholesaleCost],
        ];
    }

    /** Daily revenue totals per channel, keyed by Y-m-d. */
    public function dailyRevenue(Carbon $from, Carbon $to): array
    {
        [$f, $t] = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
        $days = [];
        for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
            $days[$d->toDateString()] = ['pos' => 0, 'orders' => 0, 'wholesale' => 0];
        }

        foreach (DB::table('sales')->where('status', 'completed')->whereBetween('created_at', [$f, $t])
            ->selectRaw('DATE(created_at) d, SUM(total) v')->groupBy('d')->get() as $r) {
            $days[$r->d]['pos'] = (float) $r->v;
        }
        foreach (DB::table('orders')->whereIn('status', Order::STOCK_HELD)->whereBetween('created_at', [$f, $t])
            ->selectRaw('DATE(created_at) d, SUM(subtotal - discount) v')->groupBy('d')->get() as $r) {
            $days[$r->d]['orders'] = (float) $r->v;
        }
        foreach (DB::table('invoices')->where('status', '!=', 'void')->whereBetween('invoice_date', [$f->toDateString(), $t->toDateString()])
            ->selectRaw('invoice_date d, SUM(total) v')->groupBy('d')->get() as $r) {
            $key = Carbon::parse($r->d)->toDateString();
            if (isset($days[$key])) {
                $days[$key]['wholesale'] = (float) $r->v;
            }
        }

        return $days;
    }

    private function sales(Carbon $from, Carbon $to): array
    {
        $rows = [];
        $totals = ['pos' => 0, 'orders' => 0, 'wholesale' => 0];
        foreach ($this->dailyRevenue($from, $to) as $day => $v) {
            $sum = $v['pos'] + $v['orders'] + $v['wholesale'];
            if ($sum == 0) {
                continue;
            }
            $rows[] = [Carbon::parse($day)->format('d M Y'), $v['pos'], $v['orders'], $v['wholesale'], $sum];
            foreach ($totals as $k => $_) {
                $totals[$k] += $v[$k];
            }
        }
        $grand = array_sum($totals);
        $rows[] = ['TOTAL', $totals['pos'], $totals['orders'], $totals['wholesale'], $grand];

        return [
            'title' => 'Sales by day',
            'headings' => ['Date', 'Shop (POS)', 'Online orders', 'Wholesale', 'Total'],
            'money' => [1, 2, 3, 4],
            'rows' => $rows,
            'summary' => ['Total sales' => money($grand)],
        ];
    }

    private function profit(Carbon $from, Carbon $to): array
    {
        $channels = $this->channelTotals($from, $to);
        $rows = [];
        $revenue = $cost = 0;
        foreach ($channels as $c) {
            $rows[] = [$c['label'], $c['count'], $c['revenue'], $c['cost'], $c['revenue'] - $c['cost']];
            $revenue += $c['revenue'];
            $cost += $c['cost'];
        }
        $gross = $revenue - $cost;
        $delivery = $channels['orders']['delivery'];
        $expenses = (float) Expense::whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])->sum('amount');
        $net = $gross - $expenses;

        $rows[] = ['Gross profit', '', $revenue, $cost, $gross];
        $rows[] = ['Less: expenses', '', '', '', -$expenses];
        $rows[] = ['NET PROFIT', '', '', '', $net];

        return [
            'title' => 'Profit & loss',
            'headings' => ['Channel', 'Count', 'Sales', 'Cost of goods', 'Profit'],
            'money' => [2, 3, 4],
            'rows' => $rows,
            'summary' => [
                'Sales' => money($revenue),
                'Cost of goods sold' => money($cost),
                'Gross profit' => money($gross).($revenue > 0 ? ' ('.round($gross / $revenue * 100, 1).'%)' : ''),
                'Expenses' => money($expenses),
                'Net profit' => money($net),
                'Delivery fees collected (not in sales)' => money($delivery),
            ],
        ];
    }

    private function topProducts(Carbon $from, Carbon $to): array
    {
        [$f, $t] = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];

        $pos = DB::table('sale_items')->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')->whereBetween('sales.created_at', [$f, $t])
            ->selectRaw('product_variant_id, quantity, line_total revenue, quantity * unit_cost cost');
        $orders = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', Order::STOCK_HELD)->whereBetween('orders.created_at', [$f, $t])
            ->selectRaw('product_variant_id, quantity, line_total revenue, quantity * unit_cost cost');
        $wholesale = DB::table('invoice_items')->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoices.status', '!=', 'void')->whereBetween('invoices.invoice_date', [$f->toDateString(), $t->toDateString()])
            ->selectRaw('product_variant_id, quantity, line_total revenue, quantity * unit_cost cost');

        $lines = DB::query()->fromSub($pos->unionAll($orders)->unionAll($wholesale), 'x')
            ->selectRaw('product_variant_id, SUM(quantity) qty, SUM(revenue) revenue, SUM(cost) cost')
            ->groupBy('product_variant_id')->orderByDesc('revenue')->limit(100)->get();

        $variants = ProductVariant::withTrashed()->with('product')->whereIn('id', $lines->pluck('product_variant_id'))->get()->keyBy('id');
        $rows = $lines->map(fn ($l) => [
            $variants[$l->product_variant_id]?->full_name ?? '#'.$l->product_variant_id,
            $variants[$l->product_variant_id]?->sku ?? '',
            (int) $l->qty,
            (float) $l->revenue,
            (float) $l->revenue - (float) $l->cost,
        ])->all();

        return [
            'title' => 'Top selling products',
            'headings' => ['Product', 'SKU', 'Qty sold', 'Sales', 'Profit'],
            'money' => [3, 4],
            'rows' => $rows,
            'summary' => ['Products sold' => count($rows), 'Units sold' => array_sum(array_column($rows, 2))],
        ];
    }

    private function stockValue(): array
    {
        $costByVariant = StockBatch::inStock()->selectRaw('product_variant_id, SUM(qty_remaining * unit_cost) v')
            ->groupBy('product_variant_id')->pluck('v', 'product_variant_id');

        $variants = ProductVariant::with('product.brand')->whereHas('product')->where('stock_qty', '>', 0)->get()
            ->sortBy(fn ($v) => $v->product->name);

        $rows = [];
        $cost = $retail = $units = 0;
        foreach ($variants as $v) {
            $c = (float) ($costByVariant[$v->id] ?? 0);
            $r = $v->stock_qty * (float) $v->retail_price;
            $rows[] = [$v->full_name, $v->product->brand?->name ?? '', $v->sku, $v->stock_qty, $c, $r];
            $cost += $c;
            $retail += $r;
            $units += $v->stock_qty;
        }
        $rows[] = ['TOTAL', '', '', $units, $cost, $retail];

        return [
            'title' => 'Stock value',
            'headings' => ['Product', 'Brand', 'SKU', 'Qty', 'Value at cost', 'Value at retail'],
            'money' => [4, 5],
            'rows' => $rows,
            'summary' => ['Units in stock' => $units, 'Value at cost' => money($cost), 'Value at retail price' => money($retail), 'Possible profit' => money($retail - $cost)],
            'no_dates' => true,
        ];
    }

    private function paymentsDue(): array
    {
        $rows = [];
        $receivable = $payable = $cod = 0;

        foreach (Customer::wholesale()->get() as $c) {
            if (($bal = $c->balance) > 0.004) {
                $overdue = $c->invoices()->whereIn('status', ['unpaid', 'partial'])->whereDate('due_date', '<', today())->exists();
                $rows[] = ['Customer owes us', $c->business_name ?: $c->name, $c->phone, $overdue ? 'Overdue' : '', $bal];
                $receivable += $bal;
            }
        }

        foreach (Order::where('payment_method', 'cod')->whereIn('status', ['dispatched', 'delivered'])->where('payment_status', 'unpaid')->get() as $o) {
            $rows[] = ['COD to collect', $o->order_no.' · '.$o->customer_name, $o->courier ?: '', $o->status_label, (float) $o->total];
            $cod += (float) $o->total;
        }

        foreach (Supplier::all() as $s) {
            if (($bal = $s->balance_due) > 0.004) {
                $rows[] = ['We owe supplier', $s->name, $s->phone, '', $bal];
                $payable += $bal;
            }
        }

        return [
            'title' => 'Payments due',
            'headings' => ['Type', 'Name', 'Phone / courier', 'Status', 'Amount'],
            'money' => [4],
            'rows' => $rows,
            'summary' => ['Wholesale customers owe' => money($receivable), 'COD still with couriers' => money($cod), 'We owe suppliers' => money($payable)],
            'no_dates' => true,
        ];
    }

    private function expiring(): array
    {
        $days = (int) setting('expiry_alert_days', 60);
        $batches = StockBatch::with('variant.product')->expiringWithin($days)->orderBy('expiry_date')->get();
        $rows = $batches->map(fn ($b) => [
            $b->variant?->full_name,
            $b->batch_no ?: '',
            $b->expiry_date->format('d M Y'),
            $b->expiry_date->isPast() ? 'Expired' : (int) today()->diffInDays($b->expiry_date).' days',
            $b->qty_remaining,
            $b->qty_remaining * (float) $b->unit_cost,
        ])->all();

        return [
            'title' => "Stock expiring within {$days} days",
            'headings' => ['Product', 'Batch', 'Expiry date', 'Time left', 'Qty', 'Value at cost'],
            'money' => [5],
            'rows' => $rows,
            'summary' => ['Batches' => count($rows), 'Value at cost' => money(array_sum(array_column($rows, 5)))],
            'no_dates' => true,
        ];
    }

    private function expenses(Carbon $from, Carbon $to): array
    {
        $rows = Expense::with('category')->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('expense_category_id, COUNT(*) n, SUM(amount) total')->groupBy('expense_category_id')
            ->orderByDesc('total')->get()
            ->map(fn ($r) => [$r->category?->name, (int) $r->n, (float) $r->total])->all();
        $total = array_sum(array_column($rows, 2));
        $rows[] = ['TOTAL', array_sum(array_column($rows, 1)), $total];

        return [
            'title' => 'Expenses by category',
            'headings' => ['Category', 'Entries', 'Amount'],
            'money' => [2],
            'rows' => $rows,
            'summary' => ['Total expenses' => money($total)],
        ];
    }
}
