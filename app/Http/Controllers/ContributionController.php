<?php

namespace App\Http\Controllers;

use App\Enums\ContributionScope;
use App\Models\Team;
use App\Services\ContributionService;
use App\Services\GradingService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ContributionController extends Controller
{
    public function __construct(
        private ContributionService $contributions,
        private GradingService $grading,
    ) {}

    public function show(Team $team): Response
    {
        $projectGrade = $this->grading->integratedProjectScore($team);

        return Inertia::render('Contributions/Show', [
            'team'             => $team->load('project'),
            'contributions'    => $team->contributions()
                ->where('scope', ContributionScope::Overall)
                ->with('user')
                ->get(),
            'individualGrades' => $this->contributions->individualGrades($team, $projectGrade),
        ]);
    }

    public function recalculate(Team $team): RedirectResponse
    {
        $this->contributions->recompute($team);

        return back()->with('success', 'Kontribusi berhasil dihitung ulang.');
    }
}
