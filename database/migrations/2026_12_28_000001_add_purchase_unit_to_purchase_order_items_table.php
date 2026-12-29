<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchase_order_items')) {
            Schema::table('purchase_order_items', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_order_items', 'order_unit')) {
                    $table->string('order_unit', 40)->nullable()->after('drug_id');
                }
                if (!Schema::hasColumn('purchase_order_items', 'conversion_factor')) {
                    $table->integer('conversion_factor')->default(1)->after('order_unit');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('purchase_order_items')) {
            Schema::table('purchase_order_items', function (Blueprint $table) {
                $cols = array_filter(['order_unit', 'conversion_factor'], fn ($c) => Schema::hasColumn('purchase_order_items', $c));
                if ($cols) $table->dropColumn($cols);
            });
        }
    }
};
