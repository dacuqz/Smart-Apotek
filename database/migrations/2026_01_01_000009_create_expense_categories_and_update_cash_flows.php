<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('expense_categories')) {
            Schema::create('expense_categories', function (Blueprint $table) {$table->id();
                $table->string('name')->unique();$table->timestamps();
            });
        }

        $defaults = [
            'Listrik',
            'Telepon & Internet',
            'Gaji Karyawan',
            'Air / PDAM',
            'Sewa Tempat',
            'ATK & Perlengkapan',
            'Kebersihan & Keamanan',
        ];

        foreach ($defaults as$name) {
            DB::table('expense_categories')->insertOrIgnore([
                'name'       => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('cash_flows', function (Blueprint $table) {
            if (!Schema::hasColumn('cash_flows', 'is_operational')) {
                $table->boolean('is_operational')->default(false)->after('type');
            }
            if (!Schema::hasColumn('cash_flows', 'proof_path')) {
                $table->string('proof_path')->nullable()->after('reference_number');
            }
        });
    }

    public function down(): void
    {
        //
    }
};
