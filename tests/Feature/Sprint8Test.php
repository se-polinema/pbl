<?php

use App\Enums\BlockStatus;
use App\Enums\ObeReportStatus;
use App\Models\BlockLecturer;
use App\Models\ObeReport;
use App\Models\TeachingEvaluation;
use App\Models\User;
use App\Services\BlockCloneService;
use App\Services\ObeReportService;
use App\Services\TeachingEvaluationService;
use Carbon\Carbon;
use Spatie\Permission\Models\Role;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    foreach (['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur'] as $r) {
        Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
    }
});

function makeObeBlock(): array
{
    $dept     = \App\Models\Department::factory()->create();
    $program  = \App\Models\StudyProgram::factory()->create(['department_id' => $dept->id]);
    $course   = \App\Models\Course::factory()->create(['study_program_id' => $program->id, 'is_pbl' => true]);
    $term     = \App\Models\AcademicTerm::factory()->create(['start_date' => '2025-09-01', 'end_date' => '2026-01-31']);
    $template = \App\Models\ScheduleTemplate::factory()->create(['total_weeks' => 16]);
    $block    = \App\Models\PblBlock::factory()->create([
        'study_program_id'     => $program->id,
        'academic_term_id'     => $term->id,
        'schedule_template_id' => $template->id,
    ]);

    $student  = User::factory()->create();
    $student->assignRole('student');
    $lecturer = User::factory()->create();
    $lecturer->assignRole('lecturer');

    BlockLecturer::create([
        'pbl_block_id'   => $block->id,
        'user_id'        => $lecturer->id,
        'course_id'      => $course->id,
        'is_coordinator' => false,
    ]);

    $block->blockCourses()->create([
        'course_id'    => $course->id,
        'grade_weight' => 100,
    ]);

    return compact('block', 'student', 'lecturer', 'course', 'term', 'template', 'program');
}

it('student can submit block-level teaching evaluation', function () {
    ['block' => $block, 'student' => $student] = makeObeBlock();

    $eval = app(TeachingEvaluationService::class)->submitBlockEval($block, $student, [
        'overall' => 4, 'relevance' => 5, 'methodology' => 4, 'support' => 3,
        'comment' => 'Sangat bermanfaat!',
    ]);

    expect($eval)->toBeInstanceOf(TeachingEvaluation::class)
        ->and($eval->lecturer_id)->toBeNull()
        ->and((float) $eval->score)->toBeGreaterThan(0);
});

it('student can submit per-lecturer teaching evaluation', function () {
    ['block' => $block, 'student' => $student, 'lecturer' => $lecturer] = makeObeBlock();

    $eval = app(TeachingEvaluationService::class)->submitLecturerEval($block, $student, $lecturer, [
        'teaching_quality' => 4, 'feedback_quality' => 5, 'availability' => 4,
    ]);

    expect($eval->lecturer_id)->toBe($lecturer->id)
        ->and((float) $eval->score)->toBeGreaterThan(0);
});

it('rejects teaching evaluation with rating outside 1-5', function () {
    ['block' => $block, 'student' => $student] = makeObeBlock();

    expect(fn () => app(TeachingEvaluationService::class)->submitBlockEval($block, $student, [
        'overall' => 6, 'relevance' => 4, 'methodology' => 4, 'support' => 4,
    ]))->toThrow(\DomainException::class);
});

it('updates existing evaluation on re-submit', function () {
    ['block' => $block, 'student' => $student] = makeObeBlock();
    $svc = app(TeachingEvaluationService::class);

    $svc->submitBlockEval($block, $student, ['overall' => 3, 'relevance' => 3, 'methodology' => 3, 'support' => 3]);
    $e2 = $svc->submitBlockEval($block, $student, ['overall' => 5, 'relevance' => 5, 'methodology' => 5, 'support' => 5]);

    expect(TeachingEvaluation::where(['pbl_block_id' => $block->id, 'user_id' => $student->id, 'lecturer_id' => null])->count())->toBe(1)
        ->and($e2->responses['overall'])->toBe(5);
});

it('evaluation_status tracks block and lecturer completion', function () {
    ['block' => $block, 'student' => $student] = makeObeBlock();
    $svc = app(TeachingEvaluationService::class);

    $status = $svc->evaluationStatus($block, $student);
    expect($status['block_done'])->toBeFalse();

    $svc->submitBlockEval($block, $student, ['overall' => 4, 'relevance' => 4, 'methodology' => 4, 'support' => 4]);
    $status2 = $svc->evaluationStatus($block, $student);
    expect($status2['block_done'])->toBeTrue();
});

it('generates OBE report as draft', function () {
    ['block' => $block, 'student' => $student] = makeObeBlock();

    $report = app(ObeReportService::class)->generate($block, $student, 'Improve project scope.');

    expect($report)->toBeInstanceOf(ObeReport::class)
        ->and($report->pbl_block_id)->toBe($block->id)
        ->and($report->status)->toBe(ObeReportStatus::Draft)
        ->and($report->improvement_actions)->toBe('Improve project scope.');
});

it('regenerates existing OBE report via updateOrCreate', function () {
    ['block' => $block, 'student' => $student] = makeObeBlock();
    $svc = app(ObeReportService::class);

    $svc->generate($block, $student, 'First actions.');
    $r2 = $svc->generate($block, $student, 'Updated actions.');

    expect(ObeReport::where('pbl_block_id', $block->id)->count())->toBe(1)
        ->and($r2->improvement_actions)->toBe('Updated actions.');
});

it('finalizes an OBE report', function () {
    ['block' => $block, 'student' => $student] = makeObeBlock();
    $svc = app(ObeReportService::class);

    $report = $svc->generate($block, $student);
    $report = $svc->finalize($report, 'Final improvement plan.');

    expect($report->status)->toBe(ObeReportStatus::Finalized)
        ->and($report->finalized_at)->not->toBeNull();
});

it('OBE report eval_summary includes teaching evaluations when present', function () {
    ['block' => $block, 'student' => $student, 'lecturer' => $lecturer] = makeObeBlock();
    $evalSvc   = app(TeachingEvaluationService::class);
    $reportSvc = app(ObeReportService::class);

    $evalSvc->submitBlockEval($block, $student, ['overall' => 5, 'relevance' => 4, 'methodology' => 4, 'support' => 5]);
    $evalSvc->submitLecturerEval($block, $student, $lecturer, ['teaching_quality' => 4, 'feedback_quality' => 4, 'availability' => 5]);

    $report = $reportSvc->generate($block, $student);

    expect($report->eval_summary['block_avg'])->toBeGreaterThan(0)
        ->and($report->eval_summary['lecturer_evals'])->toBeArray();
});

it('clones a PBL block into a new academic term', function () {
    ['block' => $block] = makeObeBlock();
    $newTerm = \App\Models\AcademicTerm::factory()->create([
        'start_date' => '2026-02-01',
        'end_date'   => '2026-06-30',
    ]);

    $cloned = app(BlockCloneService::class)->clone($block, $newTerm, 'Genap 2025/2026');

    expect($cloned)->toBeInstanceOf(\App\Models\PblBlock::class)
        ->and($cloned->academic_term_id)->toBe($newTerm->id)
        ->and($cloned->name)->toBe('Genap 2025/2026')
        ->and($cloned->status)->toBe(BlockStatus::Setup);
});

it('clone copies block courses to the new block', function () {
    ['block' => $block] = makeObeBlock();
    $newTerm = \App\Models\AcademicTerm::factory()->create(['start_date' => '2026-02-01', 'end_date' => '2026-06-30']);

    $cloned = app(BlockCloneService::class)->clone($block, $newTerm);

    expect($cloned->blockCourses()->count())->toBe($block->blockCourses()->count());
});

it('clone generates milestones with dates offset from new term start', function () {
    ['block' => $block] = makeObeBlock();
    $newTerm = \App\Models\AcademicTerm::factory()->create(['start_date' => '2026-02-01', 'end_date' => '2026-06-30']);

    \App\Models\TemplateMilestone::create([
        'schedule_template_id' => $block->schedule_template_id,
        'label'       => 'Proposal',
        'week_offset' => 4,
        'sort_order'  => 1,
        'is_gate'     => true,
        'is_proposal' => true,
        'is_defense'  => false,
        'weight'      => 15,
    ]);

    $cloned = app(BlockCloneService::class)->clone($block, $newTerm);

    $milestone      = $cloned->milestones()->first();
    $expectedDate   = Carbon::parse('2026-02-01')->addDays((4 - 1) * 7)->toDateString();

    expect($milestone)->not->toBeNull()
        ->and($milestone->due_date->toDateString())->toBe($expectedDate);
});

it('prevents cloning into the same academic term', function () {
    ['block' => $block, 'term' => $term] = makeObeBlock();

    expect(fn () => app(BlockCloneService::class)->clone($block, $term))
        ->toThrow(\DomainException::class);
});
