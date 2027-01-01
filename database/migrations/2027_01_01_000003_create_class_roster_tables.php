<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Class lists per term, and the status of a student in a term (PRD-17). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('class_group_id')->index()->constrained()->restrictOnDelete();
            $table->foreignUuid('academic_term_id')->index()->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'academic_term_id']);
        });

        Schema::create('student_term_statuses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_term_id')->index()->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->string('note', 500)->nullable();
            $table->foreignUuid('set_by_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'academic_term_id']);
        });

        $this->fillFromEnrollments();
    }

    /** A student enrolled in two classes of one term gets the one enrolled last. */
    public function fillFromEnrollments(): void
    {
        $rows = DB::table('enrollments')
            ->join('class_groups', 'class_groups.id', '=', 'enrollments.class_group_id')
            ->whereNull('enrollments.deleted_at')
            ->orderBy('enrollments.enrolled_at')
            ->orderBy('enrollments.id')
            ->get(['enrollments.user_id', 'enrollments.class_group_id', 'class_groups.academic_term_id'])
            ->keyBy(fn ($row) => "{$row->user_id}:{$row->academic_term_id}");

        $now = now();

        foreach ($rows->values()->chunk(200) as $chunk) {
            DB::table('class_members')->insert($chunk->map(fn ($row) => [
                'id' => (string) Str::uuid7(),
                'user_id' => $row->user_id,
                'class_group_id' => $row->class_group_id,
                'academic_term_id' => $row->academic_term_id,
                'created_at' => $now,
                'updated_at' => $now,
            ])->values()->all());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_term_statuses');
        Schema::dropIfExists('class_members');
    }
};
