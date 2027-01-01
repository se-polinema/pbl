<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A logbook row becomes the weekly logbook of a student: daily activities and
 * day marks, submitted per week and reviewed by several lecturers (PRD-14).
 *
 * No transaction of its own, see the semester type migration: SQLite rebuilds a
 * table to change a column, and inside a transaction the drop of `logbooks`
 * would cascade to the evidence.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE logbooks DROP CONSTRAINT IF EXISTS logbooks_status_check');
        }

        Schema::table('logbooks', function (Blueprint $table) {
            // The old columns stay, unused, until the converted data is verified.
            $table->unsignedTinyInteger('week')->nullable()->change();
            $table->text('activity')->nullable()->change();
            $table->decimal('hours', 4, 1)->nullable()->change();
            $table->string('status', 20)->default('draft')->change();
            $table->uuid('milestone_id')->nullable()->change();
        });

        Schema::table('logbooks', function (Blueprint $table) {
            $table->date('week_start')->nullable();
            $table->unsignedSmallInteger('version')->default(1);
            $table->boolean('is_late')->default(false);
            $table->unsignedSmallInteger('late_days')->default(0);
            $table->timestamp('reopened_at')->nullable();
            $table->foreignUuid('reopened_by_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('reopen_reason', 500)->nullable();
            // Verified by one lecturer before every lecturer had to approve.
            $table->boolean('verified_by_one')->default(false);
            $table->unique(['team_id', 'user_id', 'week_start']);
        });

        Schema::create('logbook_activities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('logbook_id')->constrained()->cascadeOnDelete();
            $table->date('activity_date');
            $table->text('description');
            $table->decimal('hours', 4, 1);
            $table->foreignUuid('task_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->boolean('is_late')->default(false);
            $table->unsignedSmallInteger('late_days')->default(0);
            $table->timestamps();

            $table->index(['logbook_id', 'activity_date']);
        });

        Schema::table('logbook_evidences', function (Blueprint $table) {
            $table->foreignUuid('logbook_activity_id')->nullable()->index()->constrained()->cascadeOnDelete();
        });

        Schema::create('logbook_day_marks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('logbook_id')->constrained()->cascadeOnDelete();
            $table->date('mark_date');
            $table->string('reason', 20);
            $table->string('note', 500)->nullable();
            $table->boolean('is_late')->default(false);
            $table->unsignedSmallInteger('late_days')->default(0);
            $table->timestamps();

            $table->unique(['logbook_id', 'mark_date']);
        });

        Schema::create('logbook_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('logbook_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('reviewer_id')->index()->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('decision', 20)->nullable();
            $table->text('comment')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignUuid('resolved_by_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('resolve_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['logbook_id', 'reviewer_id', 'version']);
        });

        Schema::create('logbook_review_remarks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('logbook_review_id')->index()->constrained()->cascadeOnDelete();
            // No foreign key: the remark outlives an activity removed in a revision,
            // which the submitted snapshot still shows.
            $table->uuid('logbook_activity_id');
            $table->text('remark');
            $table->timestamps();
        });

        Schema::create('logbook_review_expectations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('logbook_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('lecturer_id')->index()->constrained('users')->cascadeOnDelete();
            $table->timestamp('due_at');
            $table->string('state', 20)->default('pending');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['logbook_id', 'lecturer_id']);
            $table->index(['state', 'due_at']);
        });

        Schema::create('logbook_submissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('logbook_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->timestamp('submitted_at');
            $table->boolean('is_late')->default(false);
            $table->jsonb('snapshot');
            $table->timestamps();

            $table->unique(['logbook_id', 'version']);
        });

        Schema::create('block_calendar_exceptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pbl_block_id')->index()->constrained('pbl_blocks')->cascadeOnDelete();
            $table->date('date_from');
            $table->date('date_to');
            $table->string('label');
            $table->foreignUuid('created_by_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('pbl_blocks', fn (Blueprint $table) => $table->jsonb('logbook_settings')->nullable());
    }

    public function down(): void
    {
        Schema::table('pbl_blocks', fn (Blueprint $table) => $table->dropColumn('logbook_settings'));

        foreach ([
            'block_calendar_exceptions', 'logbook_submissions', 'logbook_review_expectations',
            'logbook_review_remarks', 'logbook_reviews', 'logbook_day_marks',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('logbook_evidences', fn (Blueprint $table) => $table->dropConstrainedForeignId('logbook_activity_id'));
        Schema::dropIfExists('logbook_activities');

        Schema::table('logbooks', function (Blueprint $table) {
            $table->dropUnique(['team_id', 'user_id', 'week_start']);
            $table->dropConstrainedForeignId('reopened_by_id');
            $table->dropColumn(['week_start', 'version', 'is_late', 'late_days', 'reopened_at', 'reopen_reason', 'verified_by_one']);
        });
    }
};
