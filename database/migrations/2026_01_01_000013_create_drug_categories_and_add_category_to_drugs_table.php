<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('drug_categories')) {
            Schema::create('drug_categories', function (Blueprint $table) {$table->id();
                $table->string('name')->unique();$table->timestamps();
            });
        }

        $defaults = [
            'Obat Bebas',
            'Obat Bebas Terbatas',
            'Obat Keras',
            'Vitamin & Suplemen',
            'Alat Kesehatan',
            'Herbal / Jamu',
        ];

        foreach ($defaults as$name) {
            DB::table('drug_categories')->insertOrIgnore([
                'name'       => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('drugs', function (Blueprint $table) {
            if (!Schema::hasColumn('drugs', 'category')) {
                $table->string('category', 80)->nullable()->after('stock_channel');
            }
        });
    }

    public function down(): void
    {
        Schema::table('drugs', function (Blueprint $table) {
            if (Schema::hasColumn('drugs', 'category')) {
                $table->dropColumn('category');
            }
        });
        Schema::dropIfExists('drug_categories');
    }
};
