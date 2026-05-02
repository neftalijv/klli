<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_id')->constrained()->cascadeOnDelete();

            $table->string('building_code', 20); // 14, A, B, Torre1
            $table->string('unit_code', 20);     // 01, 12, PH2
            $table->string('floor_label', 20)->nullable(); // PB, 1, 2, etc.
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->unique(['community_id', 'building_code', 'unit_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
