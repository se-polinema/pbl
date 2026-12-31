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
        Schema::create('peer_assessments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('milestone_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('evaluator_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignUuid('evaluatee_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignUuid('team_id')->index()->constrained()->cascadeOnDelete();
            $table->jsonb('responses');
            $table->decimal('total_score', 5, 2)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['milestone_id', 'evaluator_id', 'evaluatee_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('peer_assessments');
    }
};
