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
            $table->foreignId('study_program_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->foreignId('requested_by_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('expo_feedbacks', function (Blueprint $table) {
            $table->foreignId('entered_by_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('expo_feedbacks', fn (Blueprint $table) => $table->dropConstrainedForeignId('entered_by_id'));
        Schema::table('consultations', fn (Blueprint $table) => $table->dropConstrainedForeignId('requested_by_id'));
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('study_program_id');
            $table->dropConstrainedForeignId('department_id');
        });
    }
};
