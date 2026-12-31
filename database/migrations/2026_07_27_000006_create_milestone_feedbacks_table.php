<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milestone_feedbacks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('milestone_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('team_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('given_by_id')->index()->constrained('users')->cascadeOnDelete();
            $table->text('content');
            $table->enum('status', ['open', 'acknowledged', 'resolved'])->default('open');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milestone_feedbacks');
    }
};
