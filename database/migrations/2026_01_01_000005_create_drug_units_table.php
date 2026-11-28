<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drug_units', function (Blueprint $table) {$table->id();
            $table->string('name')->unique();$table->timestamps();
        });

        $existingUnits = DB::table('drugs')
            ->whereNotNull('unit')
            ->where('unit', '!=', '')
            ->distinct()
            ->pluck('unit');

        foreach ($existingUnits as$unitName) {
            DB::table('drug_units')->insertOrIgnore([
                'name'       => trim($unitName),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('drug_units');
    }
};
