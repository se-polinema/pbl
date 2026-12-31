<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Scope of a program coordinator or kaprodi, and of a kajur (D5).
            $table->foreignUuid('study_program_id')->index()->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('department_id')->index()->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->foreignUuid('requested_by_id')->index()->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('expo_feedbacks', function (Blueprint $table) {
            $table->foreignUuid('entered_by_id')->index()->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // SQLite cannot drop a column that is still indexed.
        $drop = function (string $table, string ...$columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as $column) {
                    $blueprint->dropIndex([$column]);
                    $blueprint->dropConstrainedForeignId($column);
                }
            });
        };

        $drop('expo_feedbacks', 'entered_by_id');
        $drop('consultations', 'requested_by_id');
        $drop('users', 'study_program_id', 'department_id');
    }
};
