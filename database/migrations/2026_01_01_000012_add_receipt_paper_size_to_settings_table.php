<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'receipt_paper_size')) {
                $table->string('receipt_paper_size', 30)->default('thermal_58')->after('theme_template');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (Schema::hasColumn('settings', 'receipt_paper_size')) {
                $table->dropColumn('receipt_paper_size');
            }
        });
    }
};
