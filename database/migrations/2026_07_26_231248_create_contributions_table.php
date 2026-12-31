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
        Schema::create('contributions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('milestone_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('scope')->default('overall'); // 'overall' or 'per_milestone'
            $table->decimal('logbook_hours', 6, 2)->default(0);
            $table->unsignedSmallInteger('verified_commits')->default(0);
            $table->unsignedSmallInteger('tasks_completed')->default(0);
            $table->decimal('peer_score', 5, 2)->nullable();
            $table->decimal('self_score', 5, 2)->nullable();
            $table->decimal('contribution_factor', 5, 4)->default(1.0000);
            $table->timestamp('computed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contributions');
    }
};
