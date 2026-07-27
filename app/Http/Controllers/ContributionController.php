<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Services\ContributionService;
use App\Services\GradingService;
use Inertia\Inertia;

class ContributionController extends Controller
{
    public function __construct(
        private ContributionService $contributions,
        private GradingService $grading,
    ) {}

    public function show(Team $team)
    {
        $this->contributions->recompute($team);

        $members      = $team->users()->get();
        $projectGrade = $this->grading->integratedProjectScore($team);

        $individualGrades = $members->map(function ($user) use ($team, $projectGrade) {
            $contribution = $team->contributions()
                ->where('user_id', $user->id)
                ->where('scope', 'overall')
                ->first();
            $factor = $contribution ? (float) $contribution->contribution_factor : 1.0;

            return [
                'user_id'             => $user->id,
                'name'                => $user->name,
                'project_grade'       => round($projectGrade, 2),
                'contribution_factor' => round($factor, 4),
                'individual_grade'    => round(min(100, $projectGrade * $factor), 2),
            ];
        });

        return Inertia::render('Contributions/Show', [
            'team'             => $team->load('project'),
            'contributions'    => $team->contributions()
                ->where('scope', 'overall')
                ->with('user')
                ->get(),
            'individualGrades' => $individualGrades,
        ]);
    }
}
