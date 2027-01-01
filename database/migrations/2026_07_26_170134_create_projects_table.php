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
        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pbl_block_id')->index()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->enum('type', ['internal', 'industry'])->default('internal');
            $table->enum('sharing_mode', ['exclusive', 'shared'])->default('exclusive');
            $table->unsignedTinyInteger('max_team_size')->default(5);
            $table->unsignedTinyInteger('max_teams')->default(1);
            $table->foreignUuid('proposed_by_id')->index()->nullable()->constrained('users')->nullOnDelete();
            $table->string('proposed_by_role', 20)->nullable();
            $table->foreignUuid('mentor_id')->index()->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['draft', 'proposed', 'reviewing', 'approved', 'rejected', 'active', 'completed'])->default('draft');
            $table->enum('visibility', ['private', 'public', 'featured'])->default('private');
            $table->timestamp('published_at')->nullable();
            $table->unsignedTinyInteger('feature_order')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
