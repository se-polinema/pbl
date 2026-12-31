<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_checklist_completions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('checklist_item_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('team_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('completed_by_id')->index()->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['checklist_item_id', 'team_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_checklist_completions');
    }
};
