<?php

use App\Exports\GradeReportExport;
use App\Exports\LogbookReportExport;
use App\Exports\SanitizesCells;
use App\Models\Cpmk;
use App\Models\CpmkAttainment;
use App\Models\Logbook;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Maatwebsite\Excel\Excel as Format;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

function firstSheet(object $export): Worksheet
{
    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($path, Excel::raw($export, Format::XLSX));

    try {
        return IOFactory::load($path)->getSheet(0);
    } finally {
        unlink($path);
    }
}

it('writes student text that looks like a formula as text', function (string $text) {
    $team = Team::factory()->create(['name' => 'Tim A']);
    $logbook = Logbook::factory()->create([
        'team_id' => $team->id, 'user_id' => User::factory()->create(['name' => '@SUM(A1)'])->id,
    ]);
    $logbook->activities()->create(['activity_date' => $logbook->week_start, 'description' => $text, 'hours' => 2]);

    $sheet = firstSheet(new LogbookReportExport($team));

    // Student, week, date, activity, hours, late days, week status, sent on.
    expect($sheet->getCell('D2')->getDataType())->toBe(DataType::TYPE_STRING)
        ->and($sheet->getCell('D2')->getValue())->toStartWith("'")
        ->and($sheet->getCell('A2')->getValue())->toBe("'@SUM(A1)")
        // Numbers stay numbers and the placeholder for a missing date stays as it is.
        ->and($sheet->getCell('E2')->getDataType())->toBe(DataType::TYPE_NUMERIC)
        ->and($sheet->getCell('H2')->getValue())->toBe('-');
})->with([
    '=HYPERLINK("http://x","y")', '+1+1', '-1+cmd', '@SUM(A1)', "\t=1+1", "\r=1+1",
]);

it('sanitizes the grade report', function () {
    $team = Team::factory()->create(['name' => '=1+1']);
    $cpmk = Cpmk::factory()->create(['description' => '+cmd']);
    CpmkAttainment::factory()->create(['team_id' => $team->id, 'cpmk_id' => $cpmk->id, 'score' => 80]);

    $sheet = firstSheet(new GradeReportExport($team->block));

    expect($sheet->getCell('A2')->getValue())->toBe("'=1+1")
        ->and($sheet->getCell('C2')->getValue())->toBe("'+cmd")
        ->and($sheet->getCell('D2')->getDataType())->toBe(DataType::TYPE_NUMERIC);
});

it('has every export class sanitize its cells', function () {
    $classes = collect(File::allFiles(app_path('Exports')))
        ->map(fn ($file) => 'App\\Exports\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname()))
        ->reject(fn (string $class) => trait_exists($class));

    expect($classes)->not->toBeEmpty();
    foreach ($classes as $class) {
        expect(class_uses($class))->toContain(SanitizesCells::class);
    }
});
