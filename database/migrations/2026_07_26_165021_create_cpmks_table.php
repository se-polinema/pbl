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
        Schema::create('cpmks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('course_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);                // e.g. "CPMK-1"
            $table->string('description');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['course_id', 'code']);
        });

        // CPL ↔ CPMK mapping
        Schema::create('cpmk_cpl', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('cpmk_id')->constrained('cpmks')->cascadeOnDelete();
            $table->foreignUuid('cpl_id')->index()->constrained('cpls')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['cpmk_id', 'cpl_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cpmk_cpl');
        Schema::dropIfExists('cpmks');
    }
};
