<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request)
    {
        $orders = Order::withCount('items')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->source, fn ($q, $s) => $q->where('source', $s))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('order_no', 'like', "%{$s}%")
                ->orWhere('customer_name', 'like', "%{$s}%")->orWhere('customer_phone', 'like', "%{$s}%")
                ->orWhere('tracking_no', 'like', "%{$s}%")))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->cod === 'pending', fn ($q) => $q->where('payment_method', 'cod')
                ->where('status', 'delivered')->where('payment_status', 'unpaid'))
            ->latest()->paginate(25)->withQueryString();

        $counts = Order::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');
        $codPending = Order::where('payment_method', 'cod')->whereIn('status', ['dispatched', 'delivered'])
            ->where('payment_status', 'unpaid')->sum('total');

        return view('orders.index', compact('orders', 'counts', 'codPending'));
    }

    public function create()
    {
        return view('orders.form', [
            'order' => new Order([
                'source' => 'whatsapp',
                'payment_method' => 'cod',
                'delivery_fee' => Setting::get('default_delivery_fee', 0),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['status'] = $request->boolean('confirm_now') ? 'confirmed' : 'pending';
        $order = $this->orders->create($data, auth()->id());

        return redirect()->route('admin.orders.show', $order)->with('success', "Order {$order->order_no} created.");
    }

    public function show(Order $order)
    {
        $order->load(['items.variant', 'logs.user', 'customer']);

        return view('orders.show', compact('order'));
    }

    public function edit(Order $order)
    {
        if ($order->stock_deducted) {
            return redirect()->route('admin.orders.show', $order)->with('error', 'Only pending orders can be edited. Cancel and re-create it if needed.');
        }
        $order->load('items.variant');

        return view('orders.form', compact('order'));
    }

    public function update(Request $request, Order $order)
    {
        $data = $this->validated($request);
        $order->update(collect($data)->only([
            'source', 'customer_name', 'customer_phone', 'customer_email', 'shipping_address', 'city',
            'payment_method', 'customer_note', 'internal_note',
        ])->all());
        $this->orders->updateItems($order, $data['items'], (float) ($data['discount'] ?? 0), (float) ($data['delivery_fee'] ?? 0));

        return redirect()->route('admin.orders.show', $order)->with('success', 'Order updated.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
            'courier' => 'nullable|string|max:60',
            'tracking_no' => 'nullable|string|max:60',
            'note' => 'nullable|string|max:255',
        ]);

        $order->update(['courier' => $data['courier'] ?? $order->courier, 'tracking_no' => $data['tracking_no'] ?? $order->tracking_no]);
        $this->orders->changeStatus($order, $data['status'], $data['note'] ?? null, auth()->id());

        return back()->with('success', 'Order is now '.Order::STATUSES[$data['status']].'.');
    }

    public function codReceived(Request $request, Order $order)
    {
        $data = $request->validate(['amount' => 'required|numeric|min:0']);
        $this->orders->markCodReceived($order, (float) $data['amount'], auth()->id());

        return back()->with('success', 'Payment recorded.');
    }

    public function markPaid(Order $order)
    {
        $order->update(['payment_status' => 'paid']);
        $order->logs()->create(['status' => $order->status, 'note' => 'Marked as paid', 'user_id' => auth()->id()]);

        return back()->with('success', 'Order marked as paid.');
    }

    public function slip(Order $order)
    {
        $order->load('items');

        return view('orders.slip', compact('order'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'source' => ['required', Rule::in(array_keys(Order::SOURCES))],
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'required|string|max:30',
            'customer_email' => 'nullable|email|max:150',
            'shipping_address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:80',
            'payment_method' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))],
            'discount' => 'nullable|numeric|min:0',
            'delivery_fee' => 'nullable|numeric|min:0',
            'customer_note' => 'nullable|string|max:1000',
            'internal_note' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.variant_id' => 'required|exists:product_variants,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ], ['items.required' => 'Add at least one product to the order.']);
    }
}
