<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\PblBlock;
use App\Models\StudyProgram;
use App\Services\AnalyticsService;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class AnalyticsController extends Controller
{
    public function __construct(private AnalyticsService $analytics) {}

    public function block(PblBlock $pblBlock)
    {
        Gate::authorize('analytics.block', $pblBlock);

        return Inertia::render('Analytics/Block', [
            'block'   => $pblBlock->load('studyProgram', 'academicTerm'),
            'summary' => $this->analytics->blockSummary($pblBlock),
        ]);
    }

    public function program(StudyProgram $studyProgram)
    {
        Gate::authorize('analytics.program', $studyProgram);

        return Inertia::render('Analytics/Program', [
            'program' => $studyProgram->load('department'),
            'summary' => $this->analytics->programSummary($studyProgram),
        ]);
    }

    public function department(Department $department)
    {
        Gate::authorize('analytics.department', $department);

        return Inertia::render('Analytics/Department', [
            'department' => $department,
            'summary'    => $this->analytics->departmentSummary($department),
        ]);
    }
}
