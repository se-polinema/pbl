<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A class of students of one study program in one term (PRD-16 CLS-1). */
    public function up(): void
    {
        Schema::create('class_groups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('study_program_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_term_id')->index()->constrained()->restrictOnDelete();
            $table->string('name', 20);
            $table->timestamps();

            $table->unique(['study_program_id', 'academic_term_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_groups');
    }
};
