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
        Schema::create('pbl_blocks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('study_program_id')->index()->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_term_id')->index()->constrained()->restrictOnDelete();
            $table->foreignUuid('schedule_template_id')->index()->constrained()->restrictOnDelete();
            $table->foreignUuid('coordinator_id')->index()->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('status', ['setup', 'proposal', 'active', 'grading', 'completed'])->default('setup');
            $table->unsignedTinyInteger('max_teams_per_project')->default(3);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pbl_blocks');
    }

};
