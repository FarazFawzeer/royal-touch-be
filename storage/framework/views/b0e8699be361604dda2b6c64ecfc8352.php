<!DOCTYPE html>
<html><head><meta charset="utf-8"><title><?php echo e($order->order_no); ?> — packing slip</title>
<style>
    body { font-family: Arial, sans-serif; font-size: 13px; color: #111; margin: 0; padding: 16px; }
    .slip { max-width: 720px; margin: auto; border: 1px dashed #999; padding: 16px; }
    h2 { margin: 0 0 4px; } .muted { color: #666; } table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th, td { padding: 6px; border-bottom: 1px solid #ddd; text-align: left; } .r { text-align: right; }
    .to { border: 2px solid #111; padding: 10px; margin-top: 12px; font-size: 15px; }
    .row { display: flex; justify-content: space-between; gap: 16px; }
    .cod { font-size: 20px; font-weight: bold; border: 2px solid #111; padding: 6px 10px; display: inline-block; margin-top: 10px; }
    @media print { .noprint { display: none; } body { padding: 0; } .slip { border: none; } }
</style></head>
<body onload="window.print()">
<div class="slip">
    <div class="row">
        <div><h2><?php echo e(setting('business_name')); ?></h2><div class="muted"><?php echo e(setting('business_phone')); ?> <?php echo e(setting('business_address')); ?></div></div>
        <div class="r"><b><?php echo e($order->order_no); ?></b><br><?php echo e($order->created_at->format('d M Y')); ?></div>
    </div>
    <div class="to">
        <b>TO:</b> <?php echo e($order->customer_name); ?> — <?php echo e($order->customer_phone); ?><br>
        <?php echo nl2br(e($order->shipping_address)); ?><?php echo e($order->city ? ', '.$order->city : ''); ?>

    </div>
    <table>
        <thead><tr><th>Item</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Total</th></tr></thead>
        <tbody>
        <?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr><td><?php echo e($i->product_name); ?><?php echo e($i->variant_name && $i->variant_name !== 'Standard' ? ' — '.$i->variant_name : ''); ?></td><td class="r"><?php echo e($i->quantity); ?></td><td class="r"><?php echo e(number_format($i->unit_price, 2)); ?></td><td class="r"><?php echo e(number_format($i->line_total, 2)); ?></td></tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
        <tfoot>
            <?php if($order->discount > 0): ?><tr><td colspan="3" class="r">Discount</td><td class="r">-<?php echo e(number_format($order->discount, 2)); ?></td></tr><?php endif; ?>
            <tr><td colspan="3" class="r">Delivery</td><td class="r"><?php echo e(number_format($order->delivery_fee, 2)); ?></td></tr>
            <tr><th colspan="3" class="r">Total</th><th class="r"><?php echo e(money($order->total)); ?></th></tr>
        </tfoot>
    </table>
    <?php if($order->payment_method === 'cod' && $order->payment_status === 'unpaid'): ?>
        <div class="cod">COLLECT CASH: <?php echo e(money($order->total)); ?></div>
    <?php else: ?>
        <div class="cod">PAID</div>
    <?php endif; ?>
    <p class="noprint"><button onclick="window.print()">Print</button></p>
</div>
</body></html>
<?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/orders/slip.blade.php ENDPATH**/ ?>