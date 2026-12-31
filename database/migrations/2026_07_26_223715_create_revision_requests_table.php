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
        Schema::create('revision_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('deliverable_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('requested_by_id')->index()->constrained('users')->cascadeOnDelete();
            $table->text('reason');
            $table->enum('status', ['open', 'addressed', 'closed'])->default('open');
            $table->timestamp('addressed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('revision_requests');
    }
};
