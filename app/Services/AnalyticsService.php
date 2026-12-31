<?php

namespace App\Services;

use App\Enums\DeliverableStatus;
use App\Models\CplAttainment;
use App\Models\CpmkAttainment;
use App\Models\Deliverable;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\PblBlock;
use App\Models\StudyProgram;
use App\Models\Team;

class AnalyticsService
{
    public function blockSummary(PblBlock $block): array
    {
        $teamIds = $block->teams()->pluck('id');

        $totalStudents = Enrollment::where('pbl_block_id', $block->id)->count();

        $avgCpmk = CpmkAttainment::whereIn('team_id', $teamIds)->avg('score') ?? 0.0;
        $avgCpl  = CplAttainment::whereIn('team_id', $teamIds)->avg('score') ?? 0.0;

        $milestones = $block->milestones()->get()->map(function ($m) use ($teamIds) {
            $teamsSubmitted = Deliverable::where('milestone_id', $m->id)
                ->whereIn('team_id', $teamIds)
                ->whereIn('status', [DeliverableStatus::Submitted, DeliverableStatus::UnderReview, DeliverableStatus::Accepted])
                ->count();

            $teamsAccepted = Deliverable::where('milestone_id', $m->id)
                ->whereIn('team_id', $teamIds)
                ->where('status', DeliverableStatus::Accepted)
                ->count();

            return [
                'label'           => $m->label,
                'status'          => $m->status,
                'teams_submitted' => $teamsSubmitted,
                'teams_accepted'  => $teamsAccepted,
            ];
        })->toArray();

        $cpmkAttainments = CpmkAttainment::with('cpmk')
            ->whereIn('team_id', $teamIds)
            ->get()
            ->groupBy('cpmk_id')
            ->map(function ($group) {
                $cpmk = $group->first()->cpmk;
                return [
                    'code'      => $cpmk->code,
                    'name'      => $cpmk->description,
                    'avg_score' => round($group->avg('score'), 2),
                ];
            })
            ->values()
            ->toArray();

        return [
            'total_teams'      => $teamIds->count(),
            'total_students'   => $totalStudents,
            'avg_cpmk_score'   => round($avgCpmk, 2),
            'avg_cpl_score'    => round($avgCpl, 2),
            'milestones'       => $milestones,
            'cpmk_attainments' => $cpmkAttainments,
        ];
    }

    public function programSummary(StudyProgram $program): array
    {
        $blocks = PblBlock::where('study_program_id', $program->id)->get();
        $totalStudents = Enrollment::whereIn('pbl_block_id', $blocks->pluck('id'))->count();

        $cpls = $program->cpls()->get();

        $cplAttainments = $cpls->map(function ($cpl) use ($blocks) {
            $trend = [];
            $allScores = [];

            foreach ($blocks as $block) {
                $teamIds = $block->teams()->pluck('id');
                $avgScore = CplAttainment::whereIn('team_id', $teamIds)
                    ->where('cpl_id', $cpl->id)
                    ->avg('score') ?? 0.0;
                $trend[]    = round($avgScore, 2);
                $allScores[] = $avgScore;
            }

            return [
                'code'      => $cpl->code,
                'name'      => $cpl->description,
                'avg_score' => count($allScores) ? round(array_sum($allScores) / count($allScores), 2) : 0.0,
                'trend'     => $trend,
            ];
        })->toArray();

        return [
            'total_blocks'    => $blocks->count(),
            'total_students'  => $totalStudents,
            'cpl_attainments' => $cplAttainments,
        ];
    }

    public function departmentSummary(Department $department): array
    {
        $programs = $department->studyPrograms()->get();

        $result = $programs->map(function ($program) {
            $blocks = PblBlock::where('study_program_id', $program->id)->get();
            $totalStudents = Enrollment::whereIn('pbl_block_id', $blocks->pluck('id'))->count();

            $teamIds = Team::whereIn('pbl_block_id', $blocks->pluck('id'))->pluck('id');
            $avgCpl  = CplAttainment::whereIn('team_id', $teamIds)->avg('score') ?? 0.0;

            return [
                'name'           => $program->name,
                'avg_cpl'        => round($avgCpl, 2),
                'total_blocks'   => $blocks->count(),
                'total_students' => $totalStudents,
            ];
        })->toArray();

        return ['programs' => $result];
    }
}
