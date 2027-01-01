<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The classes a lecturer reviews in a block. No row means every class. */
    public function up(): void
    {
        Schema::create('block_lecturer_class_groups', function (Blueprint $table) {
            $table->foreignUuid('block_lecturer_id')->constrained()->cascadeOnDelete();
            // Restricted: losing the last row would silently widen to every class.
            $table->foreignUuid('class_group_id')->index()->constrained()->restrictOnDelete();

            $table->primary(['block_lecturer_id', 'class_group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('block_lecturer_class_groups');
    }
};
