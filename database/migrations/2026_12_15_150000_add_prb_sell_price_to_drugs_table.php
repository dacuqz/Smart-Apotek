<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('drugs', 'prb_sell_price')) {
            Schema::table('drugs', function (Blueprint $table) {
                $table->decimal('prb_sell_price', 15, 2)->nullable()->after('sell_price');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('drugs', 'prb_sell_price')) {
            Schema::table('drugs', function (Blueprint $table) {
                $table->dropColumn('prb_sell_price');
            });
        }
    }
};
