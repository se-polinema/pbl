<?php

use App\Enums\SemesterType;
use App\Models\AcademicTerm;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;


function insertTerm(string $code, string $type): void
{
    DB::table('academic_terms')->insert([
        'id' => (string) Str::uuid7(), 'code' => $code, 'name' => $code, 'semester_type' => $type, 'academic_year' => 2025,
        'start_date' => '2025-09-01', 'end_date' => '2026-01-31', 'is_active' => false,
    ]);
}

it('migrates existing Indonesian semester types and back', function () {
    $migration = require database_path('migrations/2026_12_31_000001_rename_semester_type_values.php');

    $migration->down();
    insertTerm('A', 'ganjil');
    insertTerm('B', 'genap');

    $migration->up();

    expect(AcademicTerm::where('code', 'A')->first()->semester_type)->toBe(SemesterType::Odd)
        ->and(AcademicTerm::where('code', 'B')->first()->semester_type)->toBe(SemesterType::Even);

    $migration->down();

    expect(DB::table('academic_terms')->orderBy('code')->pluck('semester_type')->all())->toBe(['ganjil', 'genap']);

    $migration->up();
});

it('refuses a semester type other than odd or even', function () {
    insertTerm('C', 'ganjil');
})->throws(QueryException::class);
