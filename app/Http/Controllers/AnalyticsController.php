<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\PblBlock;
use App\Models\StudyProgram;
use App\Services\AnalyticsService;
use Inertia\Inertia;

class AnalyticsController extends Controller
{
    public function __construct(private AnalyticsService $analytics) {}

    public function block(PblBlock $pblBlock)
    {
        return Inertia::render('Analytics/Block', [
            'block'   => $pblBlock->load('studyProgram', 'academicTerm'),
            'summary' => $this->analytics->blockSummary($pblBlock),
        ]);
    }

    public function program(StudyProgram $studyProgram)
    {
        return Inertia::render('Analytics/Program', [
            'program' => $studyProgram->load('department'),
            'summary' => $this->analytics->programSummary($studyProgram),
        ]);
    }

    public function department(Department $department)
    {
        return Inertia::render('Analytics/Department', [
            'department' => $department,
            'summary'    => $this->analytics->departmentSummary($department),
        ]);
    }
}
