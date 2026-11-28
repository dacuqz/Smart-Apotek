<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'invoice_number')) {
                $table->string('invoice_number')->nullable()->after('po_number');
            }
            if (!Schema::hasColumn('purchase_orders', 'received_date')) {
                $table->date('received_date')->nullable()->after('order_date');
            }
            if (!Schema::hasColumn('purchase_orders', 'subtotal_amount')) {
                $table->decimal('subtotal_amount', 15, 2)->default(0)->after('status');
            }
            if (!Schema::hasColumn('purchase_orders', 'discount_amount')) {
                $table->decimal('discount_amount', 15, 2)->default(0)->after('subtotal_amount');
            }
            if (!Schema::hasColumn('purchase_orders', 'ppn_percent')) {
                $table->decimal('ppn_percent', 5, 2)->default(0)->after('discount_amount');
            }
            if (!Schema::hasColumn('purchase_orders', 'ppn_amount')) {
                $table->decimal('ppn_amount', 15, 2)->default(0)->after('ppn_percent');
            }
            if (!Schema::hasColumn('purchase_orders', 'payment_status')) {
                $table->string('payment_status')->default('paid')->after('total_amount');
            }
            if (!Schema::hasColumn('purchase_orders', 'delivery_proof_path')) {
                $table->string('delivery_proof_path')->nullable();
            }
            if (!Schema::hasColumn('purchase_orders', 'invoice_file_path')) {
                $table->string('invoice_file_path')->nullable();
            }
        });

        Schema::table('purchase_order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_order_items', 'qty_received')) {
                $table->integer('qty_received')->default(0)->after('qty_ordered');
            }
            if (!Schema::hasColumn('purchase_order_items', 'batch_number')) {
                $table->string('batch_number')->nullable()->after('qty_received');
            }
            if (!Schema::hasColumn('purchase_order_items', 'expired_date')) {
                $table->date('expired_date')->nullable()->after('batch_number');
            }
            if (!Schema::hasColumn('purchase_order_items', 'discount_percent')) {
                $table->decimal('discount_percent', 5, 2)->default(0)->after('buy_price');
            }
            if (!Schema::hasColumn('purchase_order_items', 'discount_amount')) {
                $table->decimal('discount_amount', 15, 2)->default(0)->after('discount_percent');
            }
            if (!Schema::hasColumn('purchase_order_items', 'subtotal')) {
                $table->decimal('subtotal', 15, 2)->default(0)->after('discount_amount');
            }
        });
    }

    public function down(): void
    {
        //
    }
};
