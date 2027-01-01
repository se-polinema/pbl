<?php

/* The two terms of the demo data: the previous one is the semester before the current one. */

use App\Models;
use Carbon\Carbon;
use Database\Seeders\Demo\AcademicDemoSeeder;
use Database\Seeders\Demo\DemoWorld;
use Database\Seeders\Demo\IdentityDemoSeeder;
use Database\Seeders\ReferenceSeeder;

it('labels the previous demo term as the semester before the current one', function (string $today, string $previous, string $current) {
    $this->travelTo(Carbon::parse($today));
    $this->seed(ReferenceSeeder::class);
    app()->instance(DemoWorld::class, new DemoWorld(Carbon::now()));
    $this->seed(IdentityDemoSeeder::class);
    $this->seed(AcademicDemoSeeder::class);

    expect(Models\AcademicTerm::orderBy('start_date')->get()->map->label->all())->toBe([$previous, $current]);
})->with([
    'odd semester' => ['2027-01-01', 'Genap 2025/2026', 'Ganjil 2026/2027'],
    'even semester' => ['2027-05-03', 'Ganjil 2026/2027', 'Genap 2026/2027'],
]);
