<?php
    $next = [
        'pending' => ['confirmed' => 'Confirm order'],
        'confirmed' => ['packed' => 'Mark packed'],
        'packed' => ['dispatched' => 'Hand to courier'],
        'dispatched' => ['delivered' => 'Mark delivered'],
    ][$order->status] ?? [];
    // WhatsApp link: local 07X numbers become 947X (Sri Lanka).
    $wa = preg_replace('/\D/', '', $order->customer_phone);
    if (str_starts_with($wa, '0')) $wa = '94'.substr($wa, 1);
?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', [
        'title' => 'Order '.$order->order_no,
        'subtitle' => $order->created_at->format('d M Y, h:i A').' · from '.$order->source_label,
        'actions' => '<a href="'.route('admin.orders.slip', $order).'" target="_blank" class="btn btn-light">Print slip</a>'
            .(! $order->stock_deducted && ! in_array($order->status, ['cancelled', 'returned']) ? '<a href="'.route('admin.orders.edit', $order).'" class="btn btn-light">Edit</a>' : ''),
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-body d-flex flex-wrap align-items-center gap-2">
                    <span class="badge bg-<?php echo e($order->status_color); ?> fs-14 me-2"><?php echo e($order->status_label); ?></span>
                    <?php $__currentLoopData = $next; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <form method="POST" action="<?php echo e(route('admin.orders.status', $order)); ?>" class="d-inline">
                            <?php echo csrf_field(); ?> <input type="hidden" name="status" value="<?php echo e($status); ?>">
                            <button class="btn btn-primary"><?php echo e($label); ?> →</button>
                        </form>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <?php if(! in_array($order->status, ['cancelled', 'returned', 'delivered'])): ?>
                        <form method="POST" action="<?php echo e(route('admin.orders.status', $order)); ?>" class="d-inline" data-confirm="Cancel this order?<?php echo e($order->stock_deducted ? ' Items will go back into stock.' : ''); ?>">
                            <?php echo csrf_field(); ?> <input type="hidden" name="status" value="cancelled">
                            <button class="btn btn-soft-danger">Cancel order</button>
                        </form>
                    <?php endif; ?>
                    <?php if(in_array($order->status, ['dispatched', 'delivered'])): ?>
                        <form method="POST" action="<?php echo e(route('admin.orders.status', $order)); ?>" class="d-inline" data-confirm="Mark as returned? Items will go back into stock.">
                            <?php echo csrf_field(); ?> <input type="hidden" name="status" value="returned">
                            <button class="btn btn-soft-dark">Returned</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-centered mb-0">
                        <thead class="table-light"><tr><th>Product</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th></tr></thead>
                        <tbody>
                            <?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td><?php echo e($item->product_name); ?> <?php if($item->variant_name && $item->variant_name !== 'Standard'): ?><span class="text-muted">— <?php echo e($item->variant_name); ?></span><?php endif; ?>
                                        <br><small class="text-muted"><?php echo e($item->variant?->sku); ?></small></td>
                                    <td class="num"><?php echo e($item->quantity); ?></td>
                                    <td class="num"><?php echo e(money($item->unit_price)); ?></td>
                                    <td class="num"><?php echo e(money($item->line_total)); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3" class="text-end">Items</td><td class="num"><?php echo e(money($order->subtotal)); ?></td></tr>
                            <?php if($order->discount > 0): ?><tr><td colspan="3" class="text-end">Discount</td><td class="num">− <?php echo e(money($order->discount)); ?></td></tr><?php endif; ?>
                            <tr><td colspan="3" class="text-end">Delivery</td><td class="num"><?php echo e(money($order->delivery_fee)); ?></td></tr>
                            <tr class="fw-bold fs-5"><td colspan="3" class="text-end">Total</td><td class="num"><?php echo e(money($order->total)); ?></td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">History</h5></div>
                <div class="card-body">
                    <ul class="timeline-sm">
                        <?php $__currentLoopData = $order->logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><b><?php echo e(\App\Models\Order::STATUSES[$log->status] ?? $log->status); ?></b>
                                <small class="text-muted"> · <?php echo e($log->created_at->format('d M Y h:i A')); ?> · <?php echo e($log->user?->name ?? 'Website'); ?></small>
                                <?php if($log->note): ?><br><small><?php echo e($log->note); ?></small><?php endif; ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Customer</h5></div>
                <div class="card-body">
                    <p class="fw-medium mb-1"><?php echo e($order->customer_name); ?></p>
                    <p class="mb-1"><?php echo e($order->customer_phone); ?>

                        <a href="tel:<?php echo e($order->customer_phone); ?>" class="ms-2">Call</a>
                        <a href="https://wa.me/<?php echo e($wa); ?>?text=<?php echo e(urlencode('Hi '.$order->customer_name.', this is '.setting('business_name').' about your order '.$order->order_no.'.')); ?>" target="_blank" rel="noopener" class="ms-2 text-success">WhatsApp</a>
                    </p>
                    <?php if($order->customer_email): ?><p class="mb-1"><?php echo e($order->customer_email); ?></p><?php endif; ?>
                    <p class="mb-0 text-muted"><?php echo nl2br(e($order->shipping_address)); ?><?php if($order->city): ?><br><?php echo e($order->city); ?><?php endif; ?></p>
                    <?php if($order->customer_note): ?><div class="alert alert-warning mt-3 mb-0 py-2"><small><b>Customer note:</b> <?php echo e($order->customer_note); ?></small></div><?php endif; ?>
                    <?php if($order->internal_note): ?><div class="alert alert-light mt-2 mb-0 py-2"><small><b>Internal:</b> <?php echo e($order->internal_note); ?></small></div><?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Payment</h5></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2"><span><?php echo e(\App\Models\Order::PAYMENT_METHODS[$order->payment_method]); ?></span><?php echo $__env->make('partials.pay-badge', ['status' => $order->payment_status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                    <?php if($order->cod_received_at): ?>
                        <p class="small text-muted mb-0">COD <?php echo e(money($order->cod_received)); ?> received <?php echo e($order->cod_received_at->format('d M Y')); ?></p>
                    <?php endif; ?>
                    <?php if($order->payment_status === 'unpaid' && ! in_array($order->status, ['cancelled', 'returned'])): ?>
                        <?php if($order->payment_method === 'cod'): ?>
                            <form method="POST" action="<?php echo e(route('admin.orders.cod', $order)); ?>" class="mt-2">
                                <?php echo csrf_field(); ?>
                                <label class="form-label small">Cash received from courier</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" name="amount" class="form-control" value="<?php echo e($order->total); ?>">
                                    <button class="btn btn-success">COD received</button>
                                </div>
                            </form>
                        <?php else: ?>
                            <form method="POST" action="<?php echo e(route('admin.orders.paid', $order)); ?>" class="mt-2"><?php echo csrf_field(); ?><button class="btn btn-success w-100">Mark as paid</button></form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Delivery</h5></div>
                <div class="card-body">
                    <form method="POST" action="<?php echo e(route('admin.orders.status', $order)); ?>">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="status" value="<?php echo e($order->status); ?>">
                        <div class="mb-2"><label class="form-label small">Courier</label>
                            <input name="courier" class="form-control" list="couriers" value="<?php echo e($order->courier); ?>">
                            <datalist id="couriers"><?php $__currentLoopData = ['Domex', 'Koombiyo', 'Pronto', 'Prompt Xpress', 'Certis Lanka', 'Sri Lanka Post', 'Own delivery']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c); ?>"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></datalist>
                        </div>
                        <div class="mb-2"><label class="form-label small">Tracking / waybill no.</label><input name="tracking_no" class="form-control" value="<?php echo e($order->tracking_no); ?>"></div>
                        <button class="btn btn-light w-100">Save delivery details</button>
                    </form>
                    <?php if($order->delivered_at): ?><p class="small text-muted mt-2 mb-0">Delivered <?php echo e($order->delivered_at->format('d M Y h:i A')); ?></p><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => $order->order_no], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/orders/show.blade.php ENDPATH**/ ?>