<?php

namespace App\Http\Controllers;

use App\Http\Resources\User\UserPresenter;
use App\Models\Assessment;
use App\Models\Rubric;
use App\Models\Team;
use App\Services\GradingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AssessmentController extends Controller
{
    public function __construct(private GradingService $grading) {}

    public function store(Request $request, Team $team)
    {
        Gate::authorize('create', [Assessment::class, $team]);

        $data = $request->validate([
            'rubric_id'      => ['required', 'integer', 'exists:rubrics,id'],
            'scores'         => ['required', 'array'],
            'feedback'       => ['nullable', 'string'],
            'deliverable_id' => ['nullable', 'integer', Rule::exists('deliverables', 'id')->where('team_id', $team->id)],
        ]);

        $rubric = Rubric::findOrFail($data['rubric_id']);

        Gate::authorize('create', [Assessment::class, $team, $rubric]);

        $this->grading->grade(
            $rubric,
            $team,
            $request->user(),
            $data['scores'],
            $data['feedback'] ?? null,
            $data['deliverable_id'] ?? null,
        );

        return back()->with('success', 'Assessment saved.');
    }

    public function show(Team $team)
    {
        Gate::authorize('viewAny', [Assessment::class, $team]);

        $assessments     = $team->assessments()->with('rubric.course', 'evaluator')->get();
        $integratedScore = $this->grading->integratedProjectScore($team);

        UserPresenter::for(auth()->user(), $team->block, $team)->on($assessments, 'evaluator');

        return Inertia::render('Assessments/Show', [
            'team'            => $team->load('project'),
            'assessments'     => $assessments,
            'integratedScore' => $integratedScore,
        ]);
    }

    public function attainments(Team $team)
    {
        Gate::authorize('viewAny', [Assessment::class, $team]);

        return Inertia::render('Assessments/Attainments', [
            'team'             => $team->load('project'),
            'cpmkAttainments'  => $team->cpmkAttainments()->with('cpmk')->get(),
            'cplAttainments'   => $team->cplAttainments()->with('cpl')->get(),
        ]);
    }
}
