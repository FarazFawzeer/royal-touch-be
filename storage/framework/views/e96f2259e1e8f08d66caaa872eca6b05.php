<!DOCTYPE html>
<html><head><meta charset="utf-8"><title><?php echo e($invoice->invoice_no); ?></title>
<style>
    @page { margin: 28px 34px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
    .head td { vertical-align: top; }
    h1 { font-size: 22px; margin: 0; color: #5b3e96; }
    .muted { color: #777; }
    table { width: 100%; border-collapse: collapse; }
    .items th { background: #f1eef6; text-align: left; padding: 7px; font-size: 10px; text-transform: uppercase; }
    .items td { padding: 7px; border-bottom: 1px solid #e5e5e5; }
    .r { text-align: right; }
    .totals td { padding: 4px 7px; }
    .big { font-size: 14px; font-weight: bold; }
    .stamp { display: inline-block; padding: 4px 12px; border: 2px solid; font-weight: bold; text-transform: uppercase; }
</style></head>
<body>
    <table class="head">
        <tr>
            <td style="width:55%">
                <?php if(setting('logo') && file_exists(public_path(setting('logo')))): ?>
                    <img src="<?php echo e(public_path(setting('logo'))); ?>" style="max-height:60px; margin-bottom:6px"><br>
                <?php endif; ?>
                <h1><?php echo e(setting('business_name')); ?></h1>
                <div class="muted"><?php echo e(setting('business_address')); ?><br><?php echo e(setting('business_phone')); ?> <?php echo e(setting('business_email')); ?></div>
            </td>
            <td class="r">
                <div style="font-size:20px; font-weight:bold">INVOICE</div>
                <div><b><?php echo e($invoice->invoice_no); ?></b></div>
                <div>Date: <?php echo e($invoice->invoice_date->format('d M Y')); ?></div>
                <?php if($invoice->due_date): ?><div>Due: <?php echo e($invoice->due_date->format('d M Y')); ?></div><?php endif; ?>
                <div style="margin-top:6px">
                    <?php ($colors = ['paid' => '#2e7d32', 'partial' => '#ef6c00', 'unpaid' => '#c62828', 'void' => '#777']); ?>
                    <span class="stamp" style="color: <?php echo e($colors[$invoice->status]); ?>"><?php echo e($invoice->status === 'partial' ? 'Part paid' : $invoice->status); ?></span>
                </div>
            </td>
        </tr>
    </table>

    <div style="margin: 18px 0 12px">
        <div class="muted" style="font-size:10px; text-transform:uppercase">Bill to</div>
        <b><?php echo e($invoice->customer->business_name ?: $invoice->customer->name); ?></b><br>
        <?php if($invoice->customer->business_name): ?><?php echo e($invoice->customer->name); ?><br><?php endif; ?>
        <?php echo e($invoice->customer->address); ?> <?php echo e($invoice->customer->city); ?><br>
        <?php echo e($invoice->customer->phone); ?>

    </div>

    <table class="items">
        <thead><tr><th style="width:5%">#</th><th>Item</th><th class="r" style="width:10%">Qty</th><th class="r" style="width:17%">Price</th><th class="r" style="width:18%">Amount</th></tr></thead>
        <tbody>
            <?php $__currentLoopData = $invoice->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e($i + 1); ?></td>
                    <td><?php echo e($item->product_name); ?><?php echo e($item->variant_name && $item->variant_name !== 'Standard' ? ' — '.$item->variant_name : ''); ?></td>
                    <td class="r"><?php echo e($item->quantity); ?></td>
                    <td class="r"><?php echo e(number_format($item->unit_price, 2)); ?></td>
                    <td class="r"><?php echo e(number_format($item->line_total, 2)); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>

    <table class="totals" style="width:45%; margin-left:55%; margin-top:10px">
        <tr><td>Subtotal</td><td class="r"><?php echo e(money($invoice->subtotal)); ?></td></tr>
        <?php if($invoice->discount > 0): ?><tr><td>Discount</td><td class="r">- <?php echo e(money($invoice->discount)); ?></td></tr><?php endif; ?>
        <tr class="big"><td>Total</td><td class="r"><?php echo e(money($invoice->total)); ?></td></tr>
        <tr><td>Paid</td><td class="r"><?php echo e(money($invoice->paid_amount)); ?></td></tr>
        <tr class="big"><td>Balance due</td><td class="r"><?php echo e(money($invoice->balance)); ?></td></tr>
    </table>

    <?php if($invoice->notes): ?><p style="margin-top:18px"><b>Notes:</b> <?php echo nl2br(e($invoice->notes)); ?></p><?php endif; ?>
    <?php if(setting('invoice_terms')): ?><p class="muted" style="margin-top:12px"><?php echo e(setting('invoice_terms')); ?></p><?php endif; ?>

    <p class="muted" style="margin-top:40px; text-align:center">Thank you for your business.</p>
</body></html>
<?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/wholesale/invoices/pdf.blade.php ENDPATH**/ ?>