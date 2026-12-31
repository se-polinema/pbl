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
        Schema::create('logbook_evidences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('logbook_id')->index()->constrained()->cascadeOnDelete();
            $table->enum('type', ['git_commit', 'file', 'url', 'task_ref']);
            $table->string('ref')->nullable();
            $table->uuid('media_uuid')->nullable();
            $table->string('provider')->nullable();
            $table->string('commit_hash', 40)->nullable();
            $table->string('author_email')->nullable();
            $table->timestamp('committed_at')->nullable();
            $table->enum('verification_status', ['pending', 'verified', 'failed', 'manual'])->default('pending');
            $table->jsonb('checks')->nullable();
            $table->foreignUuid('verified_by_id')->index()->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('logbook_evidences');
    }
};
