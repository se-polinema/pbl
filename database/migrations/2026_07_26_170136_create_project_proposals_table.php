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
        Schema::create('project_proposals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('proposer_id')->index()->constrained('users')->cascadeOnDelete();
            $table->string('proposer_role', 20);
            $table->string('title');
            $table->text('description');
            $table->text('problem_statement')->nullable();
            $table->text('expected_outcome')->nullable();
            $table->string('industry_partner')->nullable();
            $table->string('mentor_name')->nullable();
            $table->string('mentor_contact')->nullable();
            $table->enum('status', ['draft', 'submitted', 'under_review', 'approved', 'rejected', 'revision_requested'])->default('draft');
            $table->foreignUuid('reviewer_id')->index()->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reviewer_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_proposals');
    }
};
