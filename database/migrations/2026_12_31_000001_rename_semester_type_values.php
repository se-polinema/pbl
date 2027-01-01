<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const VALUES = ['ganjil' => 'odd', 'genap' => 'even'];

    public function up(): void
    {
        $this->rename(self::VALUES);
    }

    public function down(): void
    {
        $this->rename(array_flip(self::VALUES));
    }

    /** @param array<string, string> $map old value => new value */
    private function rename(array $map): void
    {
        // No transaction of its own: SQLite rebuilds the table and can only switch foreign keys off
        // outside one, otherwise the drop reaches the PBL blocks. PostgreSQL migrations already run in one.
        $this->removeConstraint();

        foreach ($map as $from => $to) {
            DB::table('academic_terms')->where('semester_type', $from)->update(['semester_type' => $to]);
        }

        $this->addConstraint(array_values($map));
    }

    private function removeConstraint(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE academic_terms DROP CONSTRAINT IF EXISTS academic_terms_semester_type_check');

            return;
        }

        Schema::table('academic_terms', fn (Blueprint $table) => $table->string('semester_type')->change());
    }

    private function addConstraint(array $values): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $list = implode(', ', array_map(fn (string $value) => "'{$value}'", $values));
            DB::statement("ALTER TABLE academic_terms ADD CONSTRAINT academic_terms_semester_type_check CHECK (semester_type IN ({$list}))");

            return;
        }

        Schema::table('academic_terms', fn (Blueprint $table) => $table->enum('semester_type', $values)->change());
    }
};
