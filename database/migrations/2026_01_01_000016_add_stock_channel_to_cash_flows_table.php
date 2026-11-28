<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_flows', function (Blueprint $table) {
            if (!Schema::hasColumn('cash_flows', 'stock_channel')) {
                $table->string('stock_channel', 20)->default('general')->after('is_operational');
            }
        });

        // Pisahkan mutasi lama terkait PRB / BPJS / JKN (pengeluaran operasional tetap general)
        DB::table('cash_flows')
            ->where('is_operational', false)
            ->where(function ($q) {$q->where('category', 'like', '%PRB%')
                  ->orWhere('category', 'like', '%BPJS%')
                  ->orWhere('category', 'like', '%JKN%');
            })
            ->update(['stock_channel' => 'prb']);
    }

    public function down(): void
    {
        Schema::table('cash_flows', function (Blueprint $table) {
            if (Schema::hasColumn('cash_flows', 'stock_channel')) {
                $table->dropColumn('stock_channel');
            }
        });
    }
};
