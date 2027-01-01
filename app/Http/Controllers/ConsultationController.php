<?php

namespace App\Http\Controllers;

use App\Support\TeamHub;
use App\Http\Resources\User\PublicUserResource;
use App\Http\Resources\User\UserPresenter;
use App\Models\Consultation;
use App\Models\Milestone;
use App\Models\Team;
use App\Models\User;
use App\Services\ConsultationService;
use App\Support\Access\Abilities;
use App\Support\Access\Scope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ConsultationController extends Controller
{
    public function __construct(private ConsultationService $consultationService) {}

    public function index(Request $request, Team $team)
    {
        Gate::authorize('viewAny', [Consultation::class, $team]);

        $consultations = $team->consultations()->with('lecturer', 'milestone')->latest('scheduled_at')->get()
            ->each(fn (Consultation $consultation) => $consultation->setAttribute('can', Abilities::of([
                'hold'   => ['hold', $consultation],
                'cancel' => ['cancel', $consultation],
            ])));
        UserPresenter::for($request->user(), $team->block, $team)->on($consultations, 'lecturer');
        $milestones    = Milestone::where('pbl_block_id', $team->pbl_block_id)->orderBy('sort_order')->get();

        return Inertia::render('Consultations/Index', [
            'hub' => TeamHub::for(auth()->user(), $team, 'consultations'),
            'team'          => $team->load('project'),
            'consultations' => $consultations,
            'milestones'    => $milestones,
            // Only a student's request has to name a lecturer.
            'lecturers'     => $this->asksForLecturer($request, $team)
                ? $team->block->blockLecturers()->with('user')->get()->pluck('user')->unique('id')->values()
                    ->map(fn (User $lecturer) => (new PublicUserResource($lecturer))->resolve())
                : [],
            'can'           => Abilities::of(['create' => ['create', [Consultation::class, $team]]]),
        ]);
    }

    public function store(Request $request, Team $team)
    {
        Gate::authorize('create', [Consultation::class, $team]);

        $requesting = $this->asksForLecturer($request, $team);

        $data = $request->validate([
            'milestone_id' => 'bail|required|uuid',
            'scheduled_at' => 'required|date',
            'topic'        => 'required|string|max:255',
            'lecturer_id'  => $requesting
                ? ['bail', 'required', 'uuid', Rule::exists('block_lecturers', 'user_id')->where('pbl_block_id', $team->pbl_block_id)]
                : ['exclude'],
        ]);

        $milestone = $team->block->milestones()->findOrFail($data['milestone_id']);
        $lecturer  = $requesting ? User::findOrFail($data['lecturer_id']) : $request->user();

        $this->consultationService->schedule($team, $lecturer, $milestone, ['requested_by_id' => $request->user()->id] + $data);

        return back()->with('success', 'Consultation scheduled.');
    }

    /** A team member asks a lecturer; lecturers and coordinators schedule with themselves. */
    private function asksForLecturer(Request $request, Team $team): bool
    {
        return $request->user()->isStudent() && app(Scope::class)->isTeamMember($request->user(), $team);
    }

    public function markHeld(Request $request, Consultation $consultation)
    {
        Gate::authorize('hold', $consultation);

        $data = $request->validate([
            'held_at'          => 'nullable|date',
            'duration_minutes' => 'nullable|integer|min:1',
            'notes'            => 'nullable|string',
            'action_items'     => 'nullable|array',
        ]);

        $this->consultationService->markHeld($consultation, $data);

        return back()->with('success', 'Consultation marked as held.');
    }

    public function cancel(Consultation $consultation)
    {
        Gate::authorize('cancel', $consultation);

        $this->consultationService->cancel($consultation);
        return back()->with('success', 'Consultation cancelled.');
    }
}
