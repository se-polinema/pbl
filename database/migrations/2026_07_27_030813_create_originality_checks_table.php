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
        Schema::create('originality_checks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('deliverable_id')->index()->nullable()->constrained()->nullOnDelete();
            $table->string('provider')->default('manual');
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->decimal('score', 5, 2)->nullable();
            $table->string('report_url')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('originality_checks');
    }
};
