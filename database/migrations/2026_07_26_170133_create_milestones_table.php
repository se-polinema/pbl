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
        Schema::create('milestones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pbl_block_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('template_milestone_id')->index()->nullable()->constrained('template_milestones')->nullOnDelete();
            $table->string('label');
            $table->date('due_date');
            $table->unsignedTinyInteger('week_offset');
            $table->unsignedTinyInteger('sort_order');
            $table->boolean('is_gate')->default(false);
            $table->boolean('is_proposal')->default(false);
            $table->boolean('is_defense')->default(false);
            $table->decimal('weight', 5, 2)->default(0);
            $table->enum('status', ['upcoming', 'open', 'closed'])->default('upcoming');
            $table->boolean('approval_required')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('milestones');
    }
};
