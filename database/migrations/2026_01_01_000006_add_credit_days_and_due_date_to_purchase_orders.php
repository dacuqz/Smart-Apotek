<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'credit_days')) {
                $table->integer('credit_days')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('purchase_orders', 'due_date')) {
                $table->date('due_date')->nullable()->after('credit_days');
            }
            if (!Schema::hasColumn('purchase_orders', 'paid_date')) {
                $table->date('paid_date')->nullable()->after('due_date');
            }
        });

        DB::table('purchase_orders')
            ->where('payment_status', 'unpaid')
            ->update(['payment_status' => 'credit']);
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {$table->dropColumn(['credit_days', 'due_date', 'paid_date']);
        });
    }
};
