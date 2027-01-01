<?php

namespace App\Http\Controllers;

use App\Support\TeamHub;
use App\Http\Requests\VisitorFeedbackRequest;
use App\Http\Requests\IndustryFeedbackRequest;
use App\Models\ExpoFeedback;
use App\Models\Team;
use App\Services\ExpoService;
use App\Support\Access\Abilities;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ExpoController extends Controller
{
    public function __construct(private ExpoService $service) {}

    public function show(Team $team)
    {
        Gate::authorize('viewAny', [ExpoFeedback::class, $team]);

        return Inertia::render('Expo/Show', [
            'hub' => TeamHub::for(auth()->user(), $team, 'milestones'),
            'team'          => $team->load('project'),
            'feedbacks'     => $team->expoFeedbacks()->latest()->get(),
            'averageRating' => $this->service->averageRating($team),
            'can'           => Abilities::of([
                'feedback'         => ['feedback', [ExpoFeedback::class, $team]],
                'industryFeedback' => ['industryFeedback', [ExpoFeedback::class, $team]],
            ]),
        ]);
    }

    public function feedback(VisitorFeedbackRequest $request, Team $team)
    {
        try {
            $this->service->submitVisitorFeedback($team, $request->validated(), $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Terima kasih atas masukan Anda!');
    }

    public function industryFeedback(IndustryFeedbackRequest $request, Team $team)
    {
        try {
            $this->service->submitIndustryFeedback($team, ['entered_by_id' => $request->user()->id] + $request->validated());
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Industry feedback submitted.');
    }
}
