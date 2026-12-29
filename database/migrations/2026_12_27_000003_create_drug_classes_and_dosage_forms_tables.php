<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('drug_classes')) {
            Schema::create('drug_classes', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80)->unique();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('dosage_forms')) {
            Schema::create('dosage_forms', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80)->unique();
                $table->timestamps();
            });
        }

        $now = now();

        $defaultClasses = [
            'Obat Bebas',
            'Obat Bebas Terbatas',
            'Obat Keras',
            'Prekursor',
            'OOT (Obat-Obat Tertentu)',
            'Psikotropika',
            'Narkotika',
            'Obat Tradisional / Herbal',
            'Alat Kesehatan (Alkes)',
        ];
        if (Schema::hasTable('drugs') && Schema::hasColumn('drugs', 'drug_class')) {
            $existing = DB::table('drugs')->whereNotNull('drug_class')->where('drug_class', '!=', '')->distinct()->pluck('drug_class')->all();
            $defaultClasses = array_unique(array_merge($defaultClasses, $existing));
        }
        foreach ($defaultClasses as $name) {
            DB::table('drug_classes')->insertOrIgnore(['name' => trim($name), 'created_at' => $now, 'updated_at' => $now]);
        }

        $defaultForms = [
            'Tablet', 'Kapsul', 'Kaplet', 'Sirup', 'Suspensi', 'Krim', 'Salep', 'Gel',
            'Inhaler', 'Injeksi', 'Nebulizer', 'Tetes', 'Serbuk', 'Spray', 'Infus', 'Suppositoria',
        ];
        if (Schema::hasTable('drugs') && Schema::hasColumn('drugs', 'dosage_form')) {
            $existing = DB::table('drugs')->whereNotNull('dosage_form')->where('dosage_form', '!=', '')->distinct()->pluck('dosage_form')->all();
            $defaultForms = array_unique(array_merge($defaultForms, $existing));
        }
        foreach ($defaultForms as $name) {
            DB::table('dosage_forms')->insertOrIgnore(['name' => trim($name), 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('drug_classes');
        Schema::dropIfExists('dosage_forms');
    }
};
