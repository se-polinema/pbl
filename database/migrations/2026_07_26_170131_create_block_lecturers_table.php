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
        Schema::create('block_lecturers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pbl_block_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('course_id')->index()->constrained()->cascadeOnDelete();
            $table->boolean('is_coordinator')->default(false);
            $table->timestamps();

            $table->unique(['pbl_block_id', 'user_id', 'course_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('block_lecturers');
    }
};
