<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing values were written with Crypt::encryptString, which the
        // `encrypted` cast reads as they are.
        Schema::table('repositories', function (Blueprint $table) {
            $table->renameColumn('token_encrypted', 'token');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('is_secret')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('repositories', function (Blueprint $table) {
            $table->renameColumn('token', 'token_encrypted');
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('is_secret');
        });
    }
};
