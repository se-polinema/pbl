<?php

namespace App\Http\Controllers;

use App\Enums\GateStatus;
use App\Enums\LogbookStatus;
use App\Enums\ProposalStatus;
use App\Enums\TaskColumn;
use App\Models\Consultation;
use App\Services\LogbookStats;
use App\Support\BlockCalendar;
use App\Models\Milestone;
use App\Models\MilestoneGate;
use App\Models\ProjectProposal;
use App\Models\Task;
use App\Services\ApprovalQueue;
use App\Services\ReviewQueue;
use App\Support\Access\Scope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        // ─── Common (all roles) ───────────────────────────────────────────
        $recentNotifications = $user->notifications()
            ->take(5)
            ->get()
            ->map(fn ($n) => [
                'id'      => $n->id,
                'message' => data_get($n->data, 'message', 'New notification'),
                'time'    => $n->created_at->diffForHumans(),
                'read'    => $n->read_at !== null,
            ]);

        $payload = [
            'unreadCount'          => $user->unreadNotifications()->count(),
            'recentNotifications'  => $recentNotifications,
            // Proposals sent back to this user, whatever the term, so that they are found.
            'proposalsToRevise'    => ProjectProposal::with('project.pblBlock')
                ->where('proposer_id', $user->id)
                ->where('status', ProposalStatus::RevisionRequested)
                ->latest('reviewed_at')
                ->get()
                ->filter(fn (ProjectProposal $proposal) => Gate::allows('revise', $proposal))
                ->map(fn (ProjectProposal $proposal) => ['projectId' => $proposal->project_id, 'title' => $proposal->title])
                ->values(),
        ];

        // ─── Student ─────────────────────────────────────────────────────
        if ($user->isStudent()) {
            $team = $user->activeTeam()?->load(['block.academicTerm', 'project', 'members']);

            $teamIds = $team ? [$team->id] : [];

            $upcomingMilestones = $team
                ? Milestone::where('pbl_block_id', $team->pbl_block_id)
                    ->whereDate('due_date', '>=', now())
                    ->orderBy('due_date')
                    ->take(4)
                    ->get(['id', 'label', 'due_date', 'is_gate', 'is_defense', 'status'])
                    ->map(fn (Milestone $m) => [...$m->only(['id', 'label', 'is_gate', 'is_defense', 'status']), 'due_date' => $m->due_date?->format('d M')])
                : collect();

            $myTasks = Task::where('assigned_to_id', $user->id)
                ->where('column', '!=', TaskColumn::Done)
                ->orderBy('due_date')
                ->take(5)
                ->get(['id', 'title', 'due_date', 'priority', 'column'])
                ->map(fn ($t) => [
                    'id'       => $t->id,
                    'title'    => $t->title,
                    'due_date' => $t->due_date?->format('d M'),
                    'priority' => $t->priority,
                    'overdue'  => $t->due_date && $t->due_date->isPast(),
                    'column'   => $t->column,
                ]);

            // The current team's weeks (LOG-20), and how many are in each state.
            $weeks = $team
                ? app(LogbookStats::class)->ofTeam($team->id, [$user->id], BlockCalendar::for($team->block))[$user->id]['weeks']
                : [];
            $states = collect($weeks)->countBy('status');

            $logbookStats = [
                'submitted' => $states->get(LogbookStatus::Submitted->value, 0),
                'verified' => $states->get(LogbookStatus::Verified->value, 0),
                'needsRevision' => $states->get(LogbookStatus::NeedsRevision->value, 0),
                'weeks' => $weeks,
            ];

            // Held back until the block's grades are released.
            $contribution = $team && app(Scope::class)->gradesReleased($team->block)
                ? $user->contributions()
                    ->where('team_id', $team->id)
                    ->latest('computed_at')
                    ->first(['contribution_factor', 'logbook_hours', 'tasks_completed', 'peer_score'])
                : null;

            $payload += [
                'student' => [
                    'team'                => $team ? [
                        'id'           => $team->id,
                        'name'         => $team->name ?? ('Team #' . $team->id),
                        'status'       => $team->status,
                        'memberCount'  => $team->members()->count(),
                        'block'        => $team->block?->name,
                        'term'         => $team->block?->academicTerm?->name,
                        'project'      => $team->project?->title,
                    ] : null,
                    'upcomingMilestones'  => $upcomingMilestones,
                    'myTasks'             => $myTasks,
                    'logbookStats'        => $logbookStats,
                    'contribution'        => $contribution,
                ],
            ];
        }

        // ─── Approver tier (lecturer / coordinator / kaprodi / kajur) ────
        if ($user->isApprover()) {
            $termId = app(\App\Services\TermContext::class)->currentId();

            // Blocks this user coordinates or teaches in, scoped to the active term.
            $ownBlockIds = $user->coordinatedBlocks()
                ->when($termId, fn ($q) => $q->where('academic_term_id', $termId))
                ->pluck('id');

            // BlockLecturer doesn't expose a pblBlock() relationship yet,
            // so scope via a sub-select rather than whereHas.
            $termBlockIds = $termId
                ? \App\Models\PblBlock::where('academic_term_id', $termId)->pluck('id')
                : null;

            $taughtBlockIds = \App\Models\BlockLecturer::where('user_id', $user->id)
                ->when($termBlockIds, fn ($q) => $q->whereIn('pbl_block_id', $termBlockIds))
                ->pluck('pbl_block_id');

            $allBlockIds = $ownBlockIds->merge($taughtBlockIds)->unique()->values();

            $teamIds = \App\Models\Team::whereIn('pbl_block_id', $allBlockIds)
                ->pluck('id');

            // A lecturer's figures are the Review queue's. Without a queue there is
            // no logbook or deliverable review (PRD-16, OVS-3), and only the
            // program coordinator decides gates.
            $waiting = $user->isLecturer() ? app(ReviewQueue::class)->counts($user) : [
                'logbooks' => 0,
                'deliverables' => 0,
                'gates' => $user->hasRole('program_coordinator')
                    ? MilestoneGate::whereIn('team_id', $teamIds)->where('status', GateStatus::Pending)->count()
                    : 0,
            ];

            // What the viewer coordinates is the Approvals list's, and nothing else.
            $approvals = Gate::allows('approvals.viewAny') ? app(ApprovalQueue::class)->counts($user) : null;

            $payload += [
                'approver' => [
                    'logbooksToVerify'     => $waiting['logbooks'],
                    'gatesToApprove'       => $waiting['gates'],
                    'deliverablesUnderReview' => $waiting['deliverables'],
                    'approvals'            => $approvals,
                    'proposalsToReview'    => $approvals['proposals'] ?? 0,
                    // The menu badge the viewer works from: the Review queue for
                    // a lecturer, the Approvals list for a coordinator.
                    'pendingActions'       => $user->isLecturer() ? $waiting['total'] : ($approvals['total'] ?? 0),
                    'upcomingConsultations' => Consultation::where('lecturer_id', $user->id)
                        ->where('scheduled_at', '>=', now())
                        ->orderBy('scheduled_at')
                        ->take(5)
                        ->get(['id', 'topic', 'scheduled_at', 'team_id'])
                        ->map(fn ($c) => [
                            'id'           => $c->id,
                            'topic'        => $c->topic ?? 'Consultation',
                            'scheduled_at' => $c->scheduled_at->format('d M H:i'),
                            'team_id'      => $c->team_id,
                        ]),
                    'mentoredProjectsCount' => $user->mentoredProjects()->count(),
                    'blocksCount'           => $allBlockIds->count(),
                    'teamsCount'            => $user->isLecturer()
                        ? app(ReviewQueue::class)->teamCount($user)
                        : $teamIds->count(),
                ],
            ];
        }

        // ─── Staff analytics (coordinator / kaprodi / kajur) ─────────────
        if ($user->isStaff()) {
            $payload['oversight'] = app(\App\Services\OversightStats::class)
                ->forUser($user, app(\App\Services\TermContext::class)->currentId());

            try {
                $analytics = app(\App\Services\AnalyticsService::class);

                // Use the first coordinated block in the active term for analytics.
                $staffTermId = app(\App\Services\TermContext::class)->currentId();
                $block = $user->coordinatedBlocks()
                    ->when($staffTermId, fn ($q) => $q->where('academic_term_id', $staffTermId))
                    ->with('studyProgram.department')
                    ->first();

                $block = $block && Gate::allows('analytics.block', $block) ? $block : null;

                $payload += [
                    'staff' => [
                        'blockSummary'   => $block ? $analytics->blockSummary($block) : null,
                        'programSummary' => $block?->studyProgram && Gate::allows('analytics.program', $block->studyProgram)
                            ? $analytics->programSummary($block->studyProgram)
                            : null,
                        'deptSummary'    => ($user->hasRole('kajur') && $block?->studyProgram?->department)
                            ? $analytics->departmentSummary($block->studyProgram->department)
                            : null,
                    ],
                ];
            } catch (\Throwable) {
                $payload += ['staff' => null];
            }
        }

        return Inertia::render('Dashboard', $payload);
    }
}
