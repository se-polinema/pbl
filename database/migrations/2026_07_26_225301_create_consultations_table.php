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
        Schema::create('consultations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('milestone_id')->index()->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUuid('lecturer_id')->index()->constrained('users')->cascadeOnDelete();
            $table->timestamp('scheduled_at');
            $table->timestamp('held_at')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('topic');
            $table->text('notes')->nullable();
            $table->jsonb('action_items')->nullable();
            $table->enum('status', ['scheduled', 'held', 'cancelled'])->default('scheduled');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consultations');
    }
};
