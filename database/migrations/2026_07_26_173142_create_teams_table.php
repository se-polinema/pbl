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
        Schema::create('teams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pbl_block_id')->index()->constrained('pbl_blocks')->cascadeOnDelete();
            $table->foreignUuid('project_id')->index()->nullable()->constrained('projects')->nullOnDelete();
            // Empty until the team has its first student (PRD-16 CLS-3).
            $table->foreignUuid('class_group_id')->index()->nullable()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code', 10)->nullable();
            $table->enum('status', ['forming', 'active', 'completed'])->default('forming');
            $table->unsignedTinyInteger('max_members')->default(5);
            $table->enum('join_mode', ['open', 'lecturer_assign'])->default('open');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('teams');
    }
};
