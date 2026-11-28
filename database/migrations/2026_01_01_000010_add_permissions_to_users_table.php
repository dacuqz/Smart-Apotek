<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'permissions')) {
                $table->json('permissions')->nullable()->after('role');
            }
        });

        // Berikan privilege dasar bagi akun non-admin yang sudah terdaftar sebelumnya
        DB::table('users')
            ->where('role', '!=', 'admin')
            ->whereNull('permissions')
            ->update([
                'permissions' => json_encode(['dashboard', 'pos', 'drugs_view', 'patients']),
            ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'permissions')) {
                $table->dropColumn('permissions');
            }
        });
    }
};
