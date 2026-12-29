<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('drug_makers')) {
            Schema::create('drug_makers', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->unique();
                $table->timestamps();
            });
        }

        Schema::table('drugs', function (Blueprint $table) {
            if (!Schema::hasColumn('drugs', 'dosage_form')) {
                $table->string('dosage_form', 80)->nullable()->after('name');
            }
            if (!Schema::hasColumn('drugs', 'drug_class')) {
                $table->string('drug_class', 80)->nullable()->after('dosage_form');
            }
            if (!Schema::hasColumn('drugs', 'maker')) {
                $table->string('maker', 120)->nullable()->after('drug_class');
            }
        });
    }

    public function down(): void
    {
        Schema::table('drugs', function (Blueprint $table) {
            $cols = array_filter(['dosage_form', 'drug_class', 'maker'], fn ($c) => Schema::hasColumn('drugs', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
        Schema::dropIfExists('drug_makers');
    }
};
