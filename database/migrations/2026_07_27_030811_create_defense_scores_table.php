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
        Schema::create('defense_scores', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('defense_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('panelist_id')->index()->constrained('users')->restrictOnDelete();
            $table->json('scores');
            $table->decimal('total_score', 5, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('scored_at')->nullable();
            $table->timestamps();

            $table->unique(['defense_id', 'panelist_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('defense_scores');
    }
};
