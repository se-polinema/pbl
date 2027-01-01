<?php

use App\Models\ClassGroup;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The year of study (Tingkat) of a class; null when the name does not tell. */
    public function up(): void
    {
        Schema::table('class_groups', function (Blueprint $table) {
            $table->unsignedSmallInteger('level')->nullable();
        });

        foreach (DB::table('class_groups')->get(['id', 'name']) as $class) {
            DB::table('class_groups')->where('id', $class->id)->update(['level' => ClassGroup::levelFromName($class->name)]);
        }
    }

    public function down(): void
    {
        Schema::table('class_groups', function (Blueprint $table) {
            $table->dropColumn('level');
        });
    }
};
