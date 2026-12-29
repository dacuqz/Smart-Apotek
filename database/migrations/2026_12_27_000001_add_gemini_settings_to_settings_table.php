<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'gemini_api_key')) {
                $table->text('gemini_api_key')->nullable()->after('theme_template');
            }
            if (!Schema::hasColumn('settings', 'gemini_model')) {
                $table->string('gemini_model', 100)->nullable()->default('gemini-2.5-flash')->after('gemini_api_key');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $cols = array_filter(['gemini_api_key', 'gemini_model'], fn ($c) => Schema::hasColumn('settings', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
