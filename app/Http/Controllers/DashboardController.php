<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\StockBatch;
use App\Services\ReportService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ReportService $reports)
    {
        $user = $request->user();
        $data = ['user' => $user];

        if ($user->canAccess('reports')) {
            $today = $reports->channelTotals(now(), now());
            $month = $reports->channelTotals(now()->startOfMonth(), now());
            $data['todaySales'] = array_sum(array_column($today, 'revenue'));
            $data['monthSales'] = array_sum(array_column($month, 'revenue'));
            $data['monthGross'] = $data['monthSales'] - array_sum(array_column($month, 'cost'));
            $data['monthChannels'] = $month;
            $data['daily'] = $reports->dailyRevenue(now()->subDays(29), now());
            $data['receivable'] = (float) Invoice::whereIn('status', ['unpaid', 'partial'])->selectRaw('SUM(total - paid_amount) v')->value('v');

            // Comparisons: today vs yesterday, this month so far vs the same days last month
            $yesterday = $reports->channelTotals(now()->subDay(), now()->subDay());
            $data['yesterdaySales'] = array_sum(array_column($yesterday, 'revenue'));
            $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth();
            $lastMonthEnd = $lastMonthStart->copy()->addDays(now()->day - 1)->min($lastMonthStart->copy()->endOfMonth());
            $lastMonth = $reports->channelTotals($lastMonthStart, $lastMonthEnd);
            $data['lastMonthSales'] = array_sum(array_column($lastMonth, 'revenue'));
            $data['lastMonthGross'] = $data['lastMonthSales'] - array_sum(array_column($lastMonth, 'cost'));

            $top = $reports->build('products', now()->startOfMonth(), now());
            $data['topProducts'] = array_map(fn ($r) => ['name' => $r[0], 'qty' => $r[2], 'revenue' => $r[3]], array_slice($top['rows'], 0, 5));
        }

        if ($user->canAccess('orders')) {
            $data['orderCounts'] = Order::selectRaw('status, COUNT(*) c')->whereIn('status', ['pending', 'confirmed', 'packed', 'dispatched'])
                ->groupBy('status')->pluck('c', 'status');
            $data['recentOrders'] = Order::latest()->limit(8)->get();
            $data['codPending'] = (float) Order::where('payment_method', 'cod')->whereIn('status', ['dispatched', 'delivered'])
                ->where('payment_status', 'unpaid')->sum('total');
        }

        if ($user->canAccess('stock') || $user->canAccess('products')) {
            $data['lowStock'] = ProductVariant::with('product')->whereHas('product', fn ($q) => $q->where('is_active', true))
                ->where('is_active', true)->lowStock()->orderBy('stock_qty')->limit(8)->get();
            $data['lowStockCount'] = ProductVariant::whereHas('product', fn ($q) => $q->where('is_active', true))->where('is_active', true)->lowStock()->count();
            $days = (int) Setting::get('expiry_alert_days', 60);
            $data['expiring'] = StockBatch::with('variant.product')->expiringWithin($days)->orderBy('expiry_date')->limit(8)->get();
            $data['expiringCount'] = StockBatch::expiringWithin($days)->count();
            $data['expiryDays'] = $days;
        }

        if ($user->canAccess('pos')) {
            $data['posToday'] = Sale::where('status', 'completed')->whereDate('created_at', today())
                ->when(! $user->canAccess('reports'), fn ($q) => $q->where('cashier_id', $user->id))
                ->selectRaw('COUNT(*) n, COALESCE(SUM(total),0) total')->first();
        }

        return view('index', $data);
    }
}
