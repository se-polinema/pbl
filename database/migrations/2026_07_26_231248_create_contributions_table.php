<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
            $table->foreignUuid('team_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('milestone_id')->index()->nullable()->constrained()->cascadeOnDelete();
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

        // milestone_id is null for the overall row and NULLs never collide, so each case has its own key.
        DB::statement('CREATE UNIQUE INDEX contributions_overall_unique ON contributions (team_id, user_id) WHERE milestone_id IS NULL');
        DB::statement('CREATE UNIQUE INDEX contributions_milestone_unique ON contributions (team_id, user_id, milestone_id) WHERE milestone_id IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contributions');
    }
};
