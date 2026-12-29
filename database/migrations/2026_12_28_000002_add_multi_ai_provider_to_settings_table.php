<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                if (!Schema::hasColumn('settings', 'ai_provider')) {
                    $table->string('ai_provider', 40)->default('gemini')->after('theme_template');
                }
                if (!Schema::hasColumn('settings', 'ai_api_key')) {
                    $table->text('ai_api_key')->nullable()->after('ai_provider');
                }
                if (!Schema::hasColumn('settings', 'ai_model')) {
                    $table->string('ai_model', 120)->nullable()->after('ai_api_key');
                }
                if (!Schema::hasColumn('settings', 'ai_base_url')) {
                    $table->string('ai_base_url', 255)->nullable()->after('ai_model');
                }
            });

            // Copy existing gemini_api_key/gemini_model if already configured
            if (Schema::hasColumn('settings', 'gemini_api_key')) {
                DB::statement("
                    UPDATE settings
                    SET ai_api_key = COALESCE(NULLIF(ai_api_key, ''), gemini_api_key),
                        ai_model   = COALESCE(NULLIF(ai_model, ''), gemini_model)
                    WHERE ai_provider = 'gemini'
                ");
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                $cols = array_filter(['ai_provider', 'ai_api_key', 'ai_model', 'ai_base_url'], fn ($c) => Schema::hasColumn('settings', $c));
                if ($cols) $table->dropColumn($cols);
            });
        }
    }
};
