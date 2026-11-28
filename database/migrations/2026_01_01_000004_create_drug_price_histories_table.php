<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drug_price_histories', function (Blueprint $table) {$table->id();
            $table->foreignId('drug_id')->constrained()->cascadeOnDelete();$table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('old_buy_price', 15, 2)->default(0);$table->decimal('new_buy_price', 15, 2)->default(0);
            $table->decimal('old_sell_price', 15, 2)->default(0);$table->decimal('new_sell_price', 15, 2)->default(0);
            $table->string('reason')->nullable();$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drug_price_histories');
    }
};
