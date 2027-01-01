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
        Schema::create('schedule_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('total_weeks')->default(16);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        // PBL schedule milestones within a template
        Schema::create('template_milestones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('schedule_template_id')->index()->constrained()->cascadeOnDelete();
            $table->string('label');                          // e.g. "Proposal", "Milestone 1", "Defense & Expo"
            $table->unsignedTinyInteger('week_offset');       // week number (1–16) when this milestone is due
            $table->unsignedTinyInteger('sort_order');
            $table->boolean('is_gate')->default(false);       // blocks next milestone until approved
            $table->boolean('is_proposal')->default(false);
            $table->boolean('is_defense')->default(false);    // M3 = defense+expo
            $table->decimal('weight', 5, 2)->default(0)->unsigned(); // % weight toward final grade
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('template_milestones');
        Schema::dropIfExists('schedule_templates');
    }
};
