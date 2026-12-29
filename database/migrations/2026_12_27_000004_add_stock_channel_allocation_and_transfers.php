<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('drug_batches') && !Schema::hasColumn('drug_batches', 'stock_channel')) {
            Schema::table('drug_batches', function (Blueprint $table) {
                $table->string('stock_channel', 20)->default('general')->after('drug_id')->index();
            });

            // Backfill existing batches from parent drug's stock_channel
            DB::statement("
                UPDATE drug_batches b
                JOIN drugs d ON d.id = b.drug_id
                SET b.stock_channel = COALESCE(NULLIF(d.stock_channel, ''), 'general')
            ");
        }

        if (Schema::hasTable('purchase_order_items')) {
            Schema::table('purchase_order_items', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_order_items', 'qty_general')) {
                    $table->integer('qty_general')->default(0)->after('qty_received');
                }
                if (!Schema::hasColumn('purchase_order_items', 'qty_prb')) {
                    $table->integer('qty_prb')->default(0)->after('qty_general');
                }
            });
        }

        if (!Schema::hasTable('stock_channel_transfers')) {
            Schema::create('stock_channel_transfers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('drug_id')->constrained('drugs')->cascadeOnDelete();
                $table->foreignId('source_batch_id')->nullable()->constrained('drug_batches')->nullOnDelete();
                $table->foreignId('target_batch_id')->nullable()->constrained('drug_batches')->nullOnDelete();
                $table->string('batch_number', 100);
                $table->date('expired_date');
                $table->string('from_channel', 20)->index();
                $table->string('to_channel', 20)->index();
                $table->integer('qty');
                $table->string('reason', 255);
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('transferred_at')->useCurrent();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_channel_transfers');
        if (Schema::hasTable('purchase_order_items')) {
            Schema::table('purchase_order_items', function (Blueprint $table) {
                $cols = array_filter(['qty_general', 'qty_prb'], fn ($c) => Schema::hasColumn('purchase_order_items', $c));
                if ($cols) $table->dropColumn($cols);
            });
        }
        if (Schema::hasTable('drug_batches') && Schema::hasColumn('drug_batches', 'stock_channel')) {
            Schema::table('drug_batches', function (Blueprint $table) {
                $table->dropColumn('stock_channel');
            });
        }
    }
};
