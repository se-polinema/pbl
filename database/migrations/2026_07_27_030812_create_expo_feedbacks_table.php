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
        Schema::create('expo_feedbacks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('team_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->index()->nullable()->constrained()->nullOnDelete();
            $table->string('visitor_name')->nullable();
            $table->string('organization')->nullable();
            $table->enum('type', ['visitor', 'industry'])->default('visitor');
            $table->unsignedTinyInteger('rating')->default(4);
            $table->text('comment')->nullable();
            $table->json('responses')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expo_feedbacks');
    }
};
