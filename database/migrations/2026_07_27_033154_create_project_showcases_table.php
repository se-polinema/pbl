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
        Schema::create('project_showcases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('tagline')->nullable();
            $table->json('story')->nullable();
            $table->string('cover_image_url')->nullable();
            $table->unsignedInteger('view_count')->default(0);
            $table->unsignedInteger('clap_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('featured_at')->nullable();
            $table->unsignedSmallInteger('feature_order')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_showcases');
    }
};
