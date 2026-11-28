<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drugs', function (Blueprint $table) {
            if (!Schema::hasColumn('drugs', 'buy_price')) {
                $table->decimal('buy_price', 15, 2)->default(0)->after('min_buffer_stock');
            }
            if (!Schema::hasColumn('drugs', 'supplier_id')) {
                $table->foreignId('supplier_id')->nullable()->after('sell_price')->constrained('suppliers')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('drugs', function (Blueprint $table) {
            if (Schema::hasColumn('drugs', 'supplier_id')) {
                $table->dropConstrainedForeignId('supplier_id');
            }
            if (Schema::hasColumn('drugs', 'buy_price')) {
                $table->dropColumn('buy_price');
            }
        });
    }
};
