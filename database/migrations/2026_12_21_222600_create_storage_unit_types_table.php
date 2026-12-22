<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('storage_unit_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::table('storage_units', function (Blueprint $table) {
            $table->foreignId('storage_unit_type_id')->nullable()->constrained('storage_unit_types')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('storage_units', function (Blueprint $table) {
            $table->dropForeign(['storage_unit_type_id']);
            $table->dropColumn('storage_unit_type_id');
        });

        Schema::dropIfExists('storage_unit_types');
    }
};