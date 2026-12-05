<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => $order->exists ? 'Edit order '.$order->order_no : 'New order',
        'subtitle' => $order->exists ? null : 'Enter an order received on WhatsApp, Facebook, Instagram, TikTok or by phone'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <form method="POST" action="<?php echo e($order->exists ? route('admin.orders.update', $order) : route('admin.orders.store')); ?>">
        <?php echo csrf_field(); ?>
        <?php if($order->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
        <div class="row">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Customer</h5></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone *</label>
                                <input name="customer_phone" id="customer_phone" class="form-control" value="<?php echo e(old('customer_phone', $order->customer_phone)); ?>" required placeholder="07X XXX XXXX" autocomplete="off">
                                <small class="text-muted" id="customerHint">Returning customers fill in automatically.</small>
                            </div>
                            <div class="col-md-6 mb-3"><label class="form-label">Name *</label><input name="customer_name" id="customer_name" class="form-control" value="<?php echo e(old('customer_name', $order->customer_name)); ?>" required></div>
                            <div class="col-md-8 mb-3"><label class="form-label">Delivery address</label><textarea name="shipping_address" id="shipping_address" rows="2" class="form-control"><?php echo e(old('shipping_address', $order->shipping_address)); ?></textarea></div>
                            <div class="col-md-4 mb-3"><label class="form-label">City</label><input name="city" id="city" class="form-control" value="<?php echo e(old('city', $order->city)); ?>"></div>
                            <div class="col-md-6 mb-0"><label class="form-label">Email</label><input type="email" name="customer_email" class="form-control" value="<?php echo e(old('customer_email', $order->customer_email)); ?>"></div>
                        </div>
                    </div>
                </div>

                <?php echo $__env->make('partials.sale-lines', [
                    'priceField' => 'retail_price',
                    'existing' => $order->exists ? $order->items->map(fn ($i) => ['variant_id' => $i->product_variant_id, 'quantity' => $i->quantity, 'unit_price' => $i->unit_price])->all() : [],
                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>

            <div class="col-xl-4">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Order came from *</label>
                            <select name="source" class="form-select" required>
                                <?php $__currentLoopData = \App\Models\Order::SOURCES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(old('source', $order->source) === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Payment *</label>
                            <select name="payment_method" class="form-select" required>
                                <?php $__currentLoopData = \App\Models\Order::PAYMENT_METHODS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(old('payment_method', $order->payment_method) === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="d-flex justify-content-between mb-2"><span>Items</span><b id="subtotal">—</b></div>
                        <div class="d-flex justify-content-between align-items-center mb-2"><span>Discount</span><input type="number" step="0.01" min="0" name="discount" class="form-control w-50 text-end calc" value="<?php echo e(old('discount', $order->discount ?? 0)); ?>"></div>
                        <div class="d-flex justify-content-between align-items-center mb-2"><span>Delivery fee</span><input type="number" step="0.01" min="0" name="delivery_fee" class="form-control w-50 text-end calc" value="<?php echo e(old('delivery_fee', $order->delivery_fee ?? 0)); ?>"></div>
                        <hr>
                        <div class="d-flex justify-content-between fs-4 mb-3"><span>Total</span><b id="total">—</b></div>

                        <div class="mb-3"><label class="form-label">Customer's note</label><textarea name="customer_note" rows="2" class="form-control"><?php echo e(old('customer_note', $order->customer_note)); ?></textarea></div>
                        <div class="mb-3"><label class="form-label">Internal note <small class="text-muted">(staff only)</small></label><textarea name="internal_note" rows="2" class="form-control"><?php echo e(old('internal_note', $order->internal_note)); ?></textarea></div>

                        <?php if (! ($order->exists)): ?>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="confirm_now" value="1" id="confirm_now" <?php if(old('confirm_now', true)): echo 'checked'; endif; ?>>
                                <label class="form-check-label" for="confirm_now">Confirm now <small class="text-muted d-block">Takes the items out of stock straight away</small></label>
                            </div>
                        <?php endif; ?>
                        <button class="btn btn-primary btn-lg w-100"><?php echo e($order->exists ? 'Save order' : 'Create order'); ?></button>
                    </div>
                </div>
            </div>
        </div>
    </form>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
    <?php echo $__env->yieldPushContent('line-scripts'); ?>
    <script>
    (function () {
        let sub = 0;
        const total = () => {
            const t = Math.max(0, sub - RT.num(document.querySelector('[name=discount]').value) + RT.num(document.querySelector('[name=delivery_fee]').value));
            document.getElementById('subtotal').textContent = RT.money(sub);
            document.getElementById('total').textContent = RT.money(t);
        };
        document.addEventListener('lines:change', e => { sub = e.detail.subtotal; total(); });
        document.querySelectorAll('.calc').forEach(el => el.addEventListener('input', total));
        total();

        // Fill in a returning customer by phone number.
        const phone = document.getElementById('customer_phone');
        phone.addEventListener('change', async () => {
            const q = phone.value.replace(/\s/g, '');
            if (q.length < 9) return;
            const res = await fetch(<?php echo json_encode(route('admin.customers.search'), 15, 512) ?> + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
            const list = await res.json();
            const c = list.find(c => (c.phone || '').replace(/\s/g, '') === q);
            if (!c) { document.getElementById('customerHint').textContent = 'New customer.'; return; }
            const set = (id, v) => { const el = document.getElementById(id); if (!el.value && v) el.value = v; };
            set('customer_name', c.name); set('shipping_address', c.address); set('city', c.city);
            document.getElementById('customerHint').textContent = 'Returning customer: ' + c.name;
        });
    })();
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => $order->exists ? 'Edit order' : 'New order'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/orders/form.blade.php ENDPATH**/ ?>