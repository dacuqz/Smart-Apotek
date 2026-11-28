<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('patient_types');

        Schema::table('drugs', function (Blueprint $table) {
            if (!Schema::hasColumn('drugs', 'stock_channel')) {
                $table->string('stock_channel')->default('general')->after('barcode'); // general | prb
            }
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'stock_channel')) {
                $table->string('stock_channel')->default('general')->after('supplier_id'); // general | prb
            }
        });

        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'patient_type')) {
                $table->string('patient_type')->default('Pasien Umum')->after('patient_id');
            }
            if (!Schema::hasColumn('sales', 'clinic_prescription_type')) {
                $table->string('clinic_prescription_type')->nullable()->after('patient_type'); // umum | jkn
            }
            if (!Schema::hasColumn('sales', 'billing_target')) {
                $table->string('billing_target')->default('cash')->after('clinic_prescription_type'); // cash | bpjs_prb | klinik_jkn
            }
            if (!Schema::hasColumn('sales', 'billing_status')) {
                $table->string('billing_status')->default('paid')->after('billing_target'); // paid | unbilled | settled
            }
            if (!Schema::hasColumn('sales', 'billed_month')) {
                $table->string('billed_month', 7)->nullable()->after('billing_status');
            }
            if (!Schema::hasColumn('sales', 'settled_date')) {
                $table->date('settled_date')->nullable()->after('billed_month');
            }
        });

        DB::table('patients')
            ->whereNotIn('patient_type', ['Pasien Umum', 'Pasien PRB', 'Pasien Klinik'])
            ->update(['patient_type' => 'Pasien Umum']);
    }

    public function down(): void
    {
        //
    }
};
