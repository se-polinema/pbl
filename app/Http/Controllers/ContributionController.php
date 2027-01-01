<?php

namespace App\Http\Controllers;

use App\Support\TeamHub;
use App\Http\Resources\User\UserPresenter;
use App\Enums\ContributionScope;
use App\Models\Contribution;
use App\Models\Team;
use App\Services\ContributionService;
use App\Services\GradingService;
use App\Services\LogbookStats;
use App\Support\BlockCalendar;
use App\Support\Access\Abilities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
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
        Gate::authorize('viewAny', [Contribution::class, $team]);

        $seesAll      = Gate::allows('viewAll', [Contribution::class, $team]);
        $own          = auth()->id();
        $projectGrade = $this->grading->integratedProjectScore($team);

        $contributions = $team->contributions()
            ->where('scope', ContributionScope::Overall)
            // A member who left for leave keeps their row, which the team page does not list.
            ->whereIn('user_id', $team->members()->select('user_id'))
            ->when(! $seesAll, fn ($q) => $q->where('user_id', $own))
            ->with('user')
            ->get();
        UserPresenter::for(auth()->user(), $team->block, $team)->on($contributions, 'user');
        // On-time and late hours and the weeks never submitted, shown and not penalized (LOG-18).
        $logbook = array_map(
            fn (array $figures) => array_intersect_key($figures, array_flip(['onTimeHours', 'lateHours', 'weeksMissing'])),
            app(LogbookStats::class)->ofTeam($team->id, $contributions->pluck('user_id'), BlockCalendar::for($team->block)),
        );

        return Inertia::render('Contributions/Show', [
            'hub' => TeamHub::for(auth()->user(), $team, 'assessment'),
            'team'             => $team->load('project'),
            'contributions'    => $contributions,
            'logbook'          => $logbook,
            'individualGrades' => $this->contributions->individualGrades($team, $projectGrade)
                ->when(! $seesAll, fn ($grades) => $grades->where('user_id', $own))
                ->values(),
            'can'              => Abilities::of(['recalculate' => ['recalculate', [Contribution::class, $team]]]),
        ]);
    }

    public function recalculate(Team $team): RedirectResponse
    {
        Gate::authorize('recalculate', [Contribution::class, $team]);

        $this->contributions->recompute($team);

        return back()->with('success', 'Kontribusi berhasil dihitung ulang.');
    }
}
