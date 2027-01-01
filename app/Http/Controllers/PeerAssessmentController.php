<?php

namespace App\Http\Controllers;

use App\Support\TeamHub;
use App\Http\Resources\User\UserPresenter;
use App\Models\Milestone;
use App\Models\PeerAssessment;
use App\Models\Team;
use App\Models\User;
use App\Services\PeerAssessmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class PeerAssessmentController extends Controller
{
    public function __construct(private PeerAssessmentService $service) {}

    public function index(Team $team, Milestone $milestone)
    {
        Gate::authorize('viewOwn', [PeerAssessment::class, $team]);

        $authUser = auth()->user();
        $members  = UserPresenter::for($authUser, $team->block, $team)->many($team->users()->get());

        return Inertia::render('PeerAssessment/Index', [
            'hub' => TeamHub::for(auth()->user(), $team, 'milestones'),
            'team'             => $team->load('project'),
            'milestone'        => $milestone,
            'members'          => $members,
            'can'              => ['submit' => Gate::allows('submit', [PeerAssessment::class, $team])],
            'completionStatus' => $this->service->completionStatus($milestone, $team),
            'myPeerGiven'      => $team->peerAssessments()
                ->where('evaluator_id', $authUser->id)
                ->where('milestone_id', $milestone->id)
                ->get(),
            'mySelf'       => $team->selfAssessments()
                ->where('user_id', $authUser->id)
                ->where('milestone_id', $milestone->id)
                ->first(),
            'myReflection' => $team->reflections()
                ->where('user_id', $authUser->id)
                ->where('milestone_id', $milestone->id)
                ->first(),
        ]);
    }

    public function storePeer(Request $request, Team $team, Milestone $milestone)
    {
        Gate::authorize('submit', [PeerAssessment::class, $team]);

        $data = $request->validate([
            'evaluatee_id'           => 'bail|required|uuid|exists:users,id',
            'responses.contribution'  => 'required|integer|between:1,4',
            'responses.communication' => 'required|integer|between:1,4',
            'responses.quality'       => 'required|integer|between:1,4',
            'responses.comment'       => 'nullable|string|max:2000',
        ]);

        try {
            $evaluatee = User::findOrFail($request->evaluatee_id);
            $this->service->submitPeer(
                $milestone,
                auth()->user(),
                $evaluatee,
                $team,
                $data['responses']
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Peer assessment submitted.');
    }

    public function storeSelf(Request $request, Team $team, Milestone $milestone)
    {
        Gate::authorize('submit', [PeerAssessment::class, $team]);

        $data = $request->validate([
            'responses.contribution'  => 'required|integer|between:1,4',
            'responses.communication' => 'required|integer|between:1,4',
            'responses.quality'       => 'required|integer|between:1,4',
            'responses.comment'       => 'nullable|string|max:2000',
        ]);

        try {
            $this->service->submitSelf(
                $milestone,
                auth()->user(),
                $team,
                $data['responses']
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Self assessment submitted.');
    }

    public function storeReflection(Request $request, Team $team, Milestone $milestone)
    {
        Gate::authorize('submit', [PeerAssessment::class, $team]);

        $data = $request->validate([
            'responses.what_went_well'   => 'required|string|max:5000',
            'responses.what_to_improve'  => 'required|string|max:5000',
            'responses.learning_outcome' => 'required|string|max:5000',
            'responses.rating'           => 'nullable|integer|between:1,5',
        ]);

        try {
            $this->service->submitReflection(
                $milestone,
                auth()->user(),
                $team,
                $data['responses']
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Reflection submitted.');
    }
}
