<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('patient_types')) {
            Schema::create('patient_types', function (Blueprint $table) {$table->id();
                $table->string('name')->unique();$table->timestamps();
            });
        }

        $defaults = [
            'Pasien Umum',
            'Pasien Klinik',
            'Pasien Resep Dokter',
            'Pasien BPJS / Asuransi',
        ];

        foreach ($defaults as$typeName) {
            DB::table('patient_types')->insertOrIgnore([
                'name'       => $typeName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('patients', function (Blueprint $table) {
            if (!Schema::hasColumn('patients', 'patient_type')) {
                $table->string('patient_type')->default('Pasien Umum')->after('name');
            }
        });

        DB::table('patients')
            ->whereNull('patient_type')
            ->orWhere('patient_type', '')
            ->update(['patient_type' => 'Pasien Umum']);
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            if (Schema::hasColumn('patients', 'patient_type')) {
                $table->dropColumn('patient_type');
            }
        });
        Schema::dropIfExists('patient_types');
    }
};
