<?php

use App\Enums\BlockStatus;
use App\Enums\ConsultationStatus;
use App\Enums\DefenseStatus;
use App\Enums\DefenseVerdict;
use App\Enums\DeliverableStatus;
use App\Enums\DemoCondition;
use App\Enums\GateStatus;
use App\Enums\LogbookStatus;
use App\Enums\MilestoneStatus;
use App\Enums\ProjectType;
use App\Enums\ProposalStatus;
use App\Enums\TaskColumn;
use App\Enums\TeamJoinMode;
use App\Enums\TeamRole;
use App\Enums\TeamStatus;
use App\Models;
use App\Services\TeamService;
use Database\Seeders\Demo\DemoWorld;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

/** Whether the account really is in the situation its label names. */
function isInCondition(DemoCondition $condition, Models\User $user): bool
{
    $team        = $user->teams()->first();
    $enrollments = Models\Enrollment::where('user_id', $user->id)->get();
    $blocks      = Models\PblBlock::whereIn('id', $enrollments->pluck('pbl_block_id'))->get();
    $inBlock     = fn (BlockStatus $status) => $blocks->contains(fn ($block) => $block->status === $status);
    $logbook     = fn (LogbookStatus $status) => $user->logbooks()->where('status', $status)->exists();
    $proposal    = fn (ProposalStatus $status) => Models\ProjectProposal::where('proposer_id', $user->id)->where('status', $status)->exists();
    $deliverable = fn (DeliverableStatus $status) => (bool) $team?->deliverables()->where('status', $status)->exists();
    $gate        = fn (GateStatus $status) => (bool) $team?->gates()->where('status', $status)->exists();
    $meeting     = fn (ConsultationStatus $status) => (bool) $team?->consultations()->where('status', $status)->exists();
    $verdict     = fn (DefenseVerdict $verdict) => (bool) $team?->defenses()->where('verdict', $verdict)->exists();
    $factor      = fn () => (float) $user->contributions()->where('team_id', $team->id)->value('contribution_factor');
    $tasks       = Models\Task::where('assigned_to_id', $user->id)->get();
    $seesGrades  = fn () => $team->assessments()->exists() && Gate::forUser($user)->allows('viewAny', [Models\Assessment::class, $team]);

    // Peer and self assessments of the two milestones the demo collects them for.
    $assessed = function (bool $done) use ($user, $team) {
        $others = $team->members()->where('user_id', '!=', $user->id)->count();

        return $team->block->milestones()->get()->take(2)->every(function ($milestone) use ($user, $others, $done) {
            $peers = $user->peerAssessmentsGiven()->where('milestone_id', $milestone->id)->count();
            $self  = $user->selfAssessments()->where('milestone_id', $milestone->id)->count();

            return $done ? $peers === $others && $self === 1 : $peers === 0 && $self === 0;
        });
    };

    $openTeams = fn () => Models\Team::whereIn('pbl_block_id', $blocks->modelKeys())
        ->where('status', TeamStatus::Forming)
        ->where('join_mode', TeamJoinMode::Open)
        ->get();

    return match ($condition) {
        // The application records no sign-in; this is every trace one could leave.
        DemoCondition::NeverSignedIn => DB::table('sessions')->where('user_id', $user->id)->doesntExist()
            && Activity::where('causer_id', $user->id)->doesntExist()
            && $user->notifications()->doesntExist() && $user->logbooks()->doesntExist(),
        DemoCondition::NameEmpty => $user->name === '',
        DemoCondition::NoBlock => $enrollments->isEmpty() && ! $user->trashed(),
        DemoCondition::FinishedAndRunningBlock => $inBlock(BlockStatus::Completed) && $inBlock(BlockStatus::Active),
        DemoCondition::Deactivated => $user->trashed(),

        DemoCondition::BlockSetup => $inBlock(BlockStatus::Setup),
        DemoCondition::BlockProposal => $inBlock(BlockStatus::Proposal),
        DemoCondition::BlockActive => $inBlock(BlockStatus::Active),
        DemoCondition::BlockGrading => $inBlock(BlockStatus::Grading),
        DemoCondition::BlockCompleted => $inBlock(BlockStatus::Completed),

        DemoCondition::NoTeam => $enrollments->isNotEmpty() && $team === null,
        DemoCondition::FormingOpenTeam => $team?->status === TeamStatus::Forming && $team->join_mode === TeamJoinMode::Open,
        DemoCondition::LecturerAssignedTeam => $team?->join_mode === TeamJoinMode::LecturerAssign,
        DemoCondition::TeamLeader => $team?->members()->where('user_id', $user->id)->value('role') === TeamRole::Leader,
        DemoCondition::TeamMember => $team?->members()->where('user_id', $user->id)->value('role') === TeamRole::Member,
        DemoCondition::OtherClass => $team === null && $openTeams()->isNotEmpty()
            && $openTeams()->every(fn ($open) => ! app(TeamService::class)->acceptsClassOf($open, $user)),

        DemoCondition::NoProject => $team?->project_id === null
            && Models\Project::where('proposed_by_id', $user->id)->doesntExist(),
        DemoCondition::ProposalDraft => $proposal(ProposalStatus::Draft),
        DemoCondition::ProposalSubmitted => $proposal(ProposalStatus::Submitted),
        DemoCondition::ProposalUnderReview => $proposal(ProposalStatus::UnderReview),
        DemoCondition::ProposalRevision => $proposal(ProposalStatus::RevisionRequested),
        DemoCondition::ProposalRejected => $proposal(ProposalStatus::Rejected),
        DemoCondition::ProposalApproved => $team?->project?->latestProposal?->status === ProposalStatus::Approved,
        DemoCondition::IndustryProject => Models\Project::where('proposed_by_id', $user->id)->where('type', ProjectType::Industry)->exists(),

        DemoCondition::LogbookNone => $team !== null && $user->logbooks()->doesntExist(),
        DemoCondition::LogbookDraft => $logbook(LogbookStatus::Draft),
        DemoCondition::LogbookSubmitted => $logbook(LogbookStatus::Submitted),
        DemoCondition::LogbookVerified => $logbook(LogbookStatus::Verified),
        DemoCondition::LogbookNeedsRevision => $logbook(LogbookStatus::NeedsRevision),

        DemoCondition::TasksEveryColumn => collect(TaskColumn::cases())->every(fn ($column) => $tasks->contains(fn ($task) => $task->column === $column)),
        DemoCondition::TasksNone => $team !== null && $tasks->isEmpty(),
        DemoCondition::DeliverableNotSubmitted => $team !== null && $team->block->milestones()->where('status', MilestoneStatus::Open)->get()
            ->contains(fn ($milestone) => $team->deliverables()->where('milestone_id', $milestone->id)->doesntExist()),
        DemoCondition::DeliverableSubmitted => $deliverable(DeliverableStatus::Submitted),
        DemoCondition::DeliverableRevision => $deliverable(DeliverableStatus::RevisionRequested),
        DemoCondition::DeliverableAccepted => $deliverable(DeliverableStatus::Accepted),
        DemoCondition::DeliverableRejected => $deliverable(DeliverableStatus::Rejected),
        DemoCondition::GatePending => $gate(GateStatus::Pending),
        DemoCondition::GateApproved => $gate(GateStatus::Approved),
        DemoCondition::GateRejected => $gate(GateStatus::Rejected),

        DemoCondition::AssessmentDone => $assessed(true),
        DemoCondition::AssessmentMissing => $assessed(false),
        DemoCondition::ContributionHigh => $factor() > 1.15,
        DemoCondition::ContributionLow => $factor() < 0.85,
        DemoCondition::GradesHidden => $team->assessments()->exists() && ! $seesGrades(),
        DemoCondition::GradesReleased => $seesGrades(),

        DemoCondition::ConsultationScheduled => $meeting(ConsultationStatus::Scheduled),
        DemoCondition::ConsultationHeld => $meeting(ConsultationStatus::Held),
        DemoCondition::ConsultationCancelled => $meeting(ConsultationStatus::Cancelled),
        DemoCondition::DefenseScheduled => (bool) $team?->defenses()->where('status', DefenseStatus::Scheduled)->exists(),
        DemoCondition::DefensePassed => $verdict(DefenseVerdict::Pass),
        DemoCondition::DefenseRevise => $verdict(DefenseVerdict::Revise),
        DemoCondition::DefenseFailed => $verdict(DefenseVerdict::Fail),
        DemoCondition::ExpoFeedback => (bool) $team?->expoFeedbacks()->exists(),
        DemoCondition::PublishedShowcase => $team?->project?->showcase?->published_at !== null && $team->project->isPublic(),

        DemoCondition::UnreadNotifications => $user->unreadNotifications()->exists(),
        DemoCondition::NoNotifications => $user->notifications()->doesntExist(),
    };
}

it('puts every labelled demo student in the situation of the label', function (bool $bulk) {
    Storage::fake('public');
    Storage::fake('deliverables');
    config(['demo.bulk' => $bulk]);
    $this->seed();

    $wrong = [];
    foreach (DemoCondition::cases() as $condition) {
        $user = Models\User::withTrashed()->where('nim', DemoWorld::nim($condition->student()))->firstOrFail();

        if (! isInCondition($condition, $user)) {
            $wrong[] = $condition->value.' (student'.$condition->student().')';
        }
    }

    expect($wrong)->toBe([]);
})->with(['scenario only' => false, 'with the bulk classes' => true]);

it('refuses the other-class student a place in an open team', function () {
    Storage::fake('public');
    Storage::fake('deliverables');
    $this->seed();

    $student = Models\User::where('nim', DemoWorld::nim(DemoCondition::OtherClass->student()))->firstOrFail();
    $team    = Models\Team::where('name', 'Tim Flamboyan')->firstOrFail();

    expect(fn () => app(TeamService::class)->join($team, $student))->toThrow(DomainException::class, 'kelas lain');
});

it('lists every condition with its NIM in the README', function () {
    $readme = file_get_contents(base_path('README.md'));

    foreach (DemoCondition::cases() as $condition) {
        expect($readme)->toContain('| '.$condition->label().' | '.DemoWorld::nim($condition->student()).' |');
    }
});
