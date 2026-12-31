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
        Schema::create('obe_reports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pbl_block_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('generated_by_id')->index()->nullable()->constrained('users')->nullOnDelete();
            $table->json('cpmk_summary');
            $table->json('cpl_summary');
            $table->json('eval_summary');
            $table->text('improvement_actions')->nullable();
            $table->enum('status', ['draft', 'finalized'])->default('draft');
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->unique('pbl_block_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('obe_reports');
    }
};
