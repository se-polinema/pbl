<?php

use App\Exports\GradeReportExport;
use App\Models\Course;
use App\Models\Cpl;
use App\Models\CplAttainment;
use App\Models\Cpmk;
use App\Models\CpmkAttainment;
use App\Models\PblBlock;
use App\Models\Team;
use App\Models\User;
use App\Services\ObeReportService;

beforeEach(function () {
    $this->block = PblBlock::factory()->create();
    $team = Team::factory()->forBlock($this->block->id)->create();
    $course = Course::factory()->create();
    $cpmk = Cpmk::create(['course_id' => $course->id, 'code' => 'CPMK-1', 'description' => 'Design a schema']);
    $cpl = Cpl::create(['study_program_id' => $this->block->study_program_id, 'code' => 'CPL-1', 'description' => 'Build systems']);

    CpmkAttainment::create(['team_id' => $team->id, 'cpmk_id' => $cpmk->id, 'score' => 80, 'computed_at' => now()]);
    CplAttainment::create(['team_id' => $team->id, 'cpl_id' => $cpl->id, 'score' => 75, 'computed_at' => now()]);
});

it('shows the code and description of every outcome in the OBE report', function () {
    $report = app(ObeReportService::class)->generate($this->block, User::factory()->create());

    expect($report->cpmk_summary[0])->toMatchArray(['code' => 'CPMK-1', 'description' => 'Design a schema'])
        ->and($report->cpl_summary[0])->toMatchArray(['code' => 'CPL-1', 'description' => 'Build systems']);

    $html = view('pdf.obe-report', [
        'block'  => $this->block->load('studyProgram', 'academicTerm'),
        'report' => $report,
    ])->render();

    expect($html)->toContain('CPMK-1', 'Design a schema', 'CPL-1', 'Build systems');
});

it('shows the code and description of every outcome in the grade export', function () {
    [$cpmkSheet, $cplSheet] = (new GradeReportExport($this->block))->sheets();

    expect($cpmkSheet->collection()->first())->toContain('CPMK-1', 'Design a schema')
        ->and($cplSheet->collection()->first())->toContain('CPL-1', 'Build systems');
});
