@extends('layouts.vertical', ['subtitle' => 'Settings'])

@section('content')
    @include('partials.page-header', ['title' => 'Business settings', 'subtitle' => 'Shown on receipts, invoices, packing slips and the website'])

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-xl-7">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Business details</h5></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">Business name *</label><input name="business_name" class="form-control" value="{{ old('business_name', $settings['business_name']) }}" required></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Phone</label><input name="business_phone" class="form-control" value="{{ old('business_phone', $settings['business_phone']) }}"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" name="business_email" class="form-control" value="{{ old('business_email', $settings['business_email']) }}"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Website</label><input name="business_website" class="form-control" placeholder="www.royaltouch.lk" value="{{ old('business_website', $settings['business_website']) }}"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Business registration no.</label><input name="business_reg_no" class="form-control" placeholder="Shown on invoices, optional" value="{{ old('business_reg_no', $settings['business_reg_no']) }}"></div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">WhatsApp number</label>
                                <input name="whatsapp_number" class="form-control" placeholder="+94 77 123 4567" value="{{ old('whatsapp_number', $settings['whatsapp_number']) }}">
                                <small class="text-muted">Used by the website's "Order on WhatsApp" button.</small>
                            </div>
                            <div class="col-12 mb-3"><label class="form-label">Address</label><textarea name="business_address" rows="2" class="form-control">{{ old('business_address', $settings['business_address']) }}</textarea></div>
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Logo</label>
                                <input type="file" name="logo" class="form-control" accept="image/*">
                                <small class="text-muted">PNG with a transparent background works best.</small>
                            </div>
                            <div class="col-md-4 mb-3 d-flex align-items-end">
                                @if ($settings['logo'])<img src="{{ asset($settings['logo']) }}" style="max-height:60px; max-width:100%" alt="logo">@endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Receipts &amp; invoices</h5></div>
                    <div class="card-body">
                        <div class="mb-3"><label class="form-label">Receipt footer</label><input name="receipt_footer" class="form-control" value="{{ old('receipt_footer', $settings['receipt_footer']) }}"></div>
                        <div class="mb-3"><label class="form-label">Signed by (name on invoices)</label><input name="signatory_name" class="form-control" placeholder="e.g. Mrs. A. Perera (Owner)" value="{{ old('signatory_name', $settings['signatory_name']) }}"></div>
                        <div class="mb-0"><label class="form-label">Invoice terms &amp; conditions</label><textarea name="invoice_terms" rows="4" class="form-control">{{ old('invoice_terms', $settings['invoice_terms']) }}</textarea><small class="text-muted">One term per line; each line becomes a numbered point on the invoice.</small></div>
                    </div>
                </div>
            </div>

            <div class="col-xl-5">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Stock &amp; orders</h5></div>
                    <div class="card-body">
                        <div class="mb-3"><label class="form-label">Currency symbol *</label><input name="currency_symbol" class="form-control" value="{{ old('currency_symbol', $settings['currency_symbol']) }}" required></div>
                        <div class="mb-3">
                            <label class="form-label">Default low-stock alert *</label>
                            <input type="number" min="0" name="low_stock_default" class="form-control" value="{{ old('low_stock_default', $settings['low_stock_default']) }}" required>
                            <small class="text-muted">Used for new products. Each size/shade can have its own.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Warn about expiry (days before) *</label>
                            <input type="number" min="1" max="730" name="expiry_alert_days" class="form-control" value="{{ old('expiry_alert_days', $settings['expiry_alert_days']) }}" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Default delivery fee *</label>
                            <input type="number" step="0.01" min="0" name="default_delivery_fee" class="form-control" value="{{ old('default_delivery_fee', $settings['default_delivery_fee']) }}" required>
                            <small class="text-muted">Added to website orders and pre-filled on new orders.</small>
                        </div>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg w-100">Save settings</button>
            </div>
        </div>
    </form>
@endsection
