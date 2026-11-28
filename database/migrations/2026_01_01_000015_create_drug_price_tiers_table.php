<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('drug_price_tiers')) {
            Schema::create('drug_price_tiers', function (Blueprint $table) {
                $table->id();$table->foreignId('drug_id')->constrained('drugs')->cascadeOnDelete();
                $table->string('label', 60);$table->unsignedInteger('min_qty');
                $table->decimal('price', 15, 2);$table->timestamps();

                $table->unique(['drug_id', 'min_qty']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('drug_price_tiers');
    }
};
