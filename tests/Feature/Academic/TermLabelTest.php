<?php

use App\Enums\SemesterType;
use App\Models\AcademicTerm;

test('the header switcher gets the full semester name without the numeric suffix', function (SemesterType $type, string $label) {
    AcademicTerm::factory()->create([
        'code'          => '2026/2027-9',
        'name'          => 'Term 2',
        'semester_type' => $type,
        'academic_year' => 2026,
    ]);

    $this->get('/')->assertInertia(fn ($page) => $page->where('terms.0.label', $label));
})->with([
    'odd'  => [SemesterType::Odd, 'Ganjil 2026/2027'],
    'even' => [SemesterType::Even, 'Genap 2026/2027'],
]);
