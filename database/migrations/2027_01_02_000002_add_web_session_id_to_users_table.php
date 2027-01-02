<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'web_session_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('web_session_id', 120)->nullable()->after('remember_token');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'web_session_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('web_session_id');
            });
        }
    }
};
