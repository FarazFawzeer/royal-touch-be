<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Indexes for the columns the list pages filter and sort by, so they stay quick as data grows. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', fn (Blueprint $t) => $t->index(['status', 'invoice_date']));
        Schema::table('purchases', fn (Blueprint $t) => $t->index('purchase_date'));
        Schema::table('customer_payments', fn (Blueprint $t) => $t->index('payment_date'));
        Schema::table('orders', fn (Blueprint $t) => $t->index(['payment_method', 'payment_status']));
    }

    public function down(): void
    {
        Schema::table('invoices', fn (Blueprint $t) => $t->dropIndex(['status', 'invoice_date']));
        Schema::table('purchases', fn (Blueprint $t) => $t->dropIndex(['purchase_date']));
        Schema::table('customer_payments', fn (Blueprint $t) => $t->dropIndex(['payment_date']));
        Schema::table('orders', fn (Blueprint $t) => $t->dropIndex(['payment_method', 'payment_status']));
    }
};
