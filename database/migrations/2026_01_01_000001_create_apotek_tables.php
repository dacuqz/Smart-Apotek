<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pengaturan White-Label Apotek (Fitur #5)
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('pharmacy_name')->default('Apotek Sehat');
            $table->string('logo_path')->nullable();
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('primary_color')->default('#0f766e');
            $table->string('currency_symbol')->default('Rp');
            $table->timestamps();
        });

        // 2. Data Distributor / PBF (Fitur #1)
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        // 3. Master Data Obat & Buffer Stock (Fitur #2 & #8)
        Schema::create('drugs', function (Blueprint $table) {
            $table->id();
            $table->string('barcode')->unique()->nullable();
            $table->string('name');
            $table->string('unit')->default('Strip');
            $table->integer('min_buffer_stock')->default(10);
            $table->decimal('sell_price', 15, 2)->default(0);
            $table->timestamps();
        });

        // 4. Stok Obat per Nomor Batch & Tanggal Kadaluarsa (Fitur #2 & #4)
        Schema::create('drug_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drug_id')->constrained('drugs')->cascadeOnDelete();
            $table->string('batch_number');
            $table->date('expired_date');
            $table->decimal('buy_price', 15, 2)->default(0);
            $table->integer('stock_qty')->default(0);
            $table->timestamps();
        });

        // 5. Pemesanan ke Distributor & Upload Dokumen (Fitur #1 & #7)
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number')->unique();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->date('order_date');
            $table->date('received_date')->nullable();
            $table->string('status')->default('ordered'); // ordered | received
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->string('delivery_proof_path')->nullable(); // Bukti barang masuk
            $table->string('invoice_file_path')->nullable();   // Faktur barang
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('drug_id')->constrained('drugs')->cascadeOnDelete();
            $table->string('batch_number')->nullable();
            $table->date('expired_date')->nullable();
            $table->integer('qty_ordered')->default(1);
            $table->integer('qty_received')->default(0);
            $table->decimal('buy_price', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->timestamps();
        });

        // 6. Penyesuaian Stok / Stock Opname (Fitur #3)
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drug_batch_id')->constrained('drug_batches')->cascadeOnDelete();
            $table->date('opname_date');
            $table->integer('system_qty');
            $table->integer('actual_qty');
            $table->integer('difference_qty');
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        // 7. Data Pasien (Fitur #10)
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('phone_wa')->nullable();
            $table->timestamps();
        });

        // 8. Penjualan, Nota Pasien & Upload Resep (Fitur #7, #8, #9)
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->dateTime('sale_date');
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('change_amount', 15, 2)->default(0);
            $table->string('prescription_path')->nullable(); // Upload resep dokter
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('drug_id')->constrained('drugs')->cascadeOnDelete();
            $table->foreignId('drug_batch_id')->nullable()->constrained('drug_batches')->nullOnDelete();
            $table->integer('qty');
            $table->decimal('sell_price', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        // 9. Laporan Arus Kas Harian (Fitur #6)
        Schema::create('cash_flows', function (Blueprint $table) {
            $table->id();
            $table->date('flow_date');
            $table->string('type'); // in | out
            $table->string('category');
            $table->decimal('amount', 15, 2);
            $table->string('description')->nullable();
            $table->string('reference_number')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_flows');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('patients');
        Schema::dropIfExists('stock_opnames');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('drug_batches');
        Schema::dropIfExists('drugs');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('settings');
    }
};
