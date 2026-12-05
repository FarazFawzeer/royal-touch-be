<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Online orders (website, WhatsApp, social media, phone).
 *
 * Stock is taken out when an order is confirmed (or created as confirmed), and put back
 * if it is cancelled or returned. Pending orders do not hold stock.
 */
class OrderService
{
    public function __construct(private InventoryService $inventory) {}

    /**
     * @param  array  $data  customer_name, customer_phone, source, items[{variant_id, quantity, unit_price?}], ...
     */
    public function create(array $data, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($data, $userId) {
            $customer = $this->findOrCreateCustomer($data);
            [$lines, $subtotal] = $this->buildLines($data['items'], $data['use_listed_prices'] ?? false);

            $discount = (float) ($data['discount'] ?? 0);
            $delivery = (float) ($data['delivery_fee'] ?? 0);

            $order = Order::create([
                'order_no' => DocumentNumber::next(Order::class, 'order_no', 'ORD'),
                'source' => $data['source'],
                'customer_id' => $customer?->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'shipping_address' => $data['shipping_address'] ?? null,
                'city' => $data['city'] ?? null,
                'status' => 'pending',
                'payment_method' => $data['payment_method'] ?? 'cod',
                'payment_status' => $data['payment_status'] ?? 'unpaid',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'delivery_fee' => $delivery,
                'total' => max(0, $subtotal - $discount + $delivery),
                'customer_note' => $data['customer_note'] ?? null,
                'internal_note' => $data['internal_note'] ?? null,
                'created_by' => $userId,
            ]);

            $order->items()->createMany($lines);
            $order->logs()->create(['status' => 'pending', 'note' => 'Order received from '.$order->source_label, 'user_id' => $userId]);

            if (($data['status'] ?? 'pending') !== 'pending') {
                $this->changeStatus($order, $data['status'], null, $userId);
            }

            return $order->fresh(['items']);
        });
    }

    /** Replace the items of a pending order. */
    public function updateItems(Order $order, array $items, float $discount, float $deliveryFee): void
    {
        if ($order->stock_deducted) {
            throw ValidationException::withMessages(['items' => 'Items can only be changed while the order is pending.']);
        }

        DB::transaction(function () use ($order, $items, $discount, $deliveryFee) {
            [$lines, $subtotal] = $this->buildLines($items, false);
            $order->items()->delete();
            $order->items()->createMany($lines);
            $order->update([
                'subtotal' => $subtotal,
                'discount' => $discount,
                'delivery_fee' => $deliveryFee,
                'total' => max(0, $subtotal - $discount + $deliveryFee),
            ]);
        });
    }

    public function changeStatus(Order $order, string $status, ?string $note = null, ?int $userId = null): void
    {
        if (! array_key_exists($status, Order::STATUSES) || $status === $order->status) {
            return;
        }

        DB::transaction(function () use ($order, $status, $note, $userId) {
            // Lock the order and work from its saved state, so two clicks can't take the stock twice.
            $fresh = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($fresh->status === $status) {
                return;
            }
            $order->setRawAttributes($fresh->getAttributes(), true);
            $holdsStock = in_array($status, Order::STOCK_HELD, true);

            if ($holdsStock && ! $order->stock_deducted) {
                foreach ($order->items as $item) {
                    $cost = $this->inventory->deduct($item->variant, $item->quantity, 'order', $order, "Order {$order->order_no}");
                    $item->update(['unit_cost' => $cost]);
                }
                $order->stock_deducted = true;
            }

            if (in_array($status, ['cancelled', 'returned'], true) && $order->stock_deducted) {
                $this->inventory->restore($order, 'order_return', "Order {$order->order_no} {$status}");
                $order->stock_deducted = false;
            }

            if ($status === 'delivered') {
                $order->delivered_at = now();
                if ($order->payment_method !== 'cod') {
                    $order->payment_status = 'paid';
                }
            }

            $order->status = $status;
            $order->save();
            $order->logs()->create(['status' => $status, 'note' => $note, 'user_id' => $userId]);
        });
    }

    /** Record the cash collected by the courier for a COD order. */
    public function markCodReceived(Order $order, float $amount, ?int $userId = null): void
    {
        $order->update([
            'cod_received' => $amount,
            'cod_received_at' => now(),
            'payment_status' => 'paid',
        ]);
        $order->logs()->create(['status' => $order->status, 'note' => 'COD received: '.money($amount), 'user_id' => $userId]);
    }

    private function buildLines(array $items, bool $useListedPrices): array
    {
        $lines = [];
        $subtotal = 0;

        foreach ($items as $row) {
            $variant = ProductVariant::with('product')->findOrFail($row['variant_id']);
            $qty = (int) $row['quantity'];
            // Website orders always use the listed price; staff may override it.
            $price = $useListedPrices || ! isset($row['unit_price']) ? (float) $variant->retail_price : (float) $row['unit_price'];

            $lines[] = [
                'product_variant_id' => $variant->id,
                'product_name' => $variant->product->name,
                'variant_name' => $variant->name,
                'quantity' => $qty,
                'unit_price' => $price,
                'unit_cost' => $variant->cost_price,
                'line_total' => $qty * $price,
            ];
            $subtotal += $qty * $price;
        }

        return [$lines, $subtotal];
    }

    private function findOrCreateCustomer(array $data): ?Customer
    {
        if (! empty($data['customer_id'])) {
            return Customer::find($data['customer_id']);
        }
        if (empty($data['customer_phone'])) {
            return null;
        }

        return Customer::firstOrCreate(
            ['phone' => $data['customer_phone']],
            [
                'name' => $data['customer_name'],
                'type' => 'retail',
                'email' => $data['customer_email'] ?? null,
                'address' => $data['shipping_address'] ?? null,
                'city' => $data['city'] ?? null,
            ]
        );
    }
}
