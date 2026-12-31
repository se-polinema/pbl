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
        Schema::create('defenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('milestone_id')->index()->constrained()->cascadeOnDelete();
            $table->timestamp('scheduled_at')->nullable();
            $table->string('location')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->json('panel_user_ids')->nullable();
            $table->enum('status', ['scheduled', 'in_progress', 'completed'])->default('scheduled');
            $table->enum('verdict', ['pass', 'revise', 'fail'])->nullable();
            $table->text('verdict_notes')->nullable();
            $table->timestamp('concluded_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['team_id', 'milestone_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('defenses');
    }
};
