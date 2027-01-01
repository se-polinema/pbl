<?php

namespace App\Http\Controllers;

use App\Support\TeamHub;
use App\Http\Requests\StoreAssessmentRequest;
use App\Http\Resources\User\UserPresenter;
use App\Models\Assessment;
use App\Models\Rubric;
use App\Models\Team;
use App\Services\GradingService;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class AssessmentController extends Controller
{
    public function __construct(private GradingService $grading) {}

    public function store(StoreAssessmentRequest $request, Team $team)
    {
        $data   = $request->validated();
        $rubric = Rubric::findOrFail($data['rubric_id']);

        Gate::authorize('create', [Assessment::class, $team, $rubric]);

        $this->grading->grade(
            $rubric,
            $team,
            $request->user(),
            $team->deliverables()->findOrFail($data['deliverable_id']),
            array_map('intval', $data['scores']),
            $data['feedback'] ?? null,
        );

        return back()->with('success', 'Assessment saved.');
    }

    public function show(Team $team)
    {
        Gate::authorize('viewAny', [Assessment::class, $team]);

        $assessments     = $team->assessments()->with('rubric.course', 'evaluator', 'deliverable.milestone')->get();
        $integratedScore = $this->grading->integratedProjectScore($team);

        UserPresenter::for(auth()->user(), $team->block, $team)->on($assessments, 'evaluator');

        return Inertia::render('Assessments/Show', [
            'hub' => TeamHub::for(auth()->user(), $team, 'assessment'),
            'team'            => $team->load('project'),
            'assessments'     => $assessments,
            'integratedScore' => $integratedScore,
        ]);
    }

    public function attainments(Team $team)
    {
        Gate::authorize('viewAny', [Assessment::class, $team]);

        return Inertia::render('Assessments/Attainments', [
            'hub' => TeamHub::for(auth()->user(), $team, 'assessment'),
            'team'             => $team->load('project'),
            'cpmkAttainments'  => $team->cpmkAttainments()->with('cpmk')->get(),
            'cplAttainments'   => $team->cplAttainments()->with('cpl')->get(),
        ]);
    }
}
