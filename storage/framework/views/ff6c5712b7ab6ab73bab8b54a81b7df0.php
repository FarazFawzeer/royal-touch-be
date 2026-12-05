<!DOCTYPE html>
<html><head><meta charset="utf-8"><title><?php echo e($sale->sale_no); ?></title>
<style>
    /* Sized for 80mm thermal printers; also fine on 58mm. */
    @page { size: 80mm auto; margin: 0; }
    body { font-family: 'Courier New', monospace; font-size: 12px; width: 72mm; margin: 0 auto; padding: 4mm 0; color: #000; }
    .c { text-align: center; } .r { text-align: right; } .b { font-weight: bold; }
    hr { border: none; border-top: 1px dashed #000; margin: 6px 0; }
    table { width: 100%; border-collapse: collapse; } td { vertical-align: top; padding: 1px 0; }
    .big { font-size: 16px; font-weight: bold; }
    .void { border: 2px solid #000; padding: 4px; font-size: 18px; font-weight: bold; text-align: center; margin: 6px 0; }
    @media print { .noprint { display: none; } }
</style></head>
<body onload="window.print()">
    <div class="c">
        <?php if(setting('logo')): ?><img src="<?php echo e(asset(setting('logo'))); ?>" style="max-width: 50mm; max-height: 22mm"><br><?php endif; ?>
        <div class="big"><?php echo e(setting('business_name')); ?></div>
        <?php if(setting('business_address')): ?><?php echo e(setting('business_address')); ?><br><?php endif; ?>
        <?php if(setting('business_phone')): ?>Tel: <?php echo e(setting('business_phone')); ?><?php endif; ?>
    </div>
    <hr>
    <table>
        <tr><td>Receipt</td><td class="r b"><?php echo e($sale->sale_no); ?></td></tr>
        <tr><td>Date</td><td class="r"><?php echo e($sale->created_at->format('d/m/Y h:i A')); ?></td></tr>
        <tr><td>Cashier</td><td class="r"><?php echo e($sale->cashier?->name); ?></td></tr>
    </table>
    <?php if($sale->status === 'void'): ?><div class="void">VOID</div><?php endif; ?>
    <hr>
    <table>
        <?php $__currentLoopData = $sale->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr><td colspan="2"><?php echo e($item->product_name); ?><?php echo e($item->variant_name && $item->variant_name !== 'Standard' ? ' '.$item->variant_name : ''); ?></td></tr>
            <tr><td>&nbsp;&nbsp;<?php echo e($item->quantity); ?> x <?php echo e(number_format($item->unit_price, 2)); ?></td><td class="r"><?php echo e(number_format($item->line_total, 2)); ?></td></tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </table>
    <hr>
    <table>
        <tr><td>Subtotal</td><td class="r"><?php echo e(number_format($sale->subtotal, 2)); ?></td></tr>
        <?php if($sale->discount > 0): ?><tr><td>Discount</td><td class="r">-<?php echo e(number_format($sale->discount, 2)); ?></td></tr><?php endif; ?>
        <tr class="big"><td>TOTAL</td><td class="r"><?php echo e(money($sale->total)); ?></td></tr>
        <tr><td><?php echo e(['cash' => 'Cash', 'card' => 'Card', 'bank_transfer' => 'Transfer'][$sale->payment_method] ?? $sale->payment_method); ?></td><td class="r"><?php echo e(number_format($sale->amount_tendered, 2)); ?></td></tr>
        <?php if($sale->change_due > 0): ?><tr class="b"><td>Change</td><td class="r"><?php echo e(number_format($sale->change_due, 2)); ?></td></tr><?php endif; ?>
    </table>
    <hr>
    <div class="c"><?php echo e($sale->items->sum('quantity')); ?> item(s)<br><br><?php echo e(setting('receipt_footer')); ?></div>
    <p class="c noprint"><button onclick="window.print()">Print again</button> <button onclick="window.close()">Close</button></p>
</body></html>
<?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/pos/receipt.blade.php ENDPATH**/ ?>