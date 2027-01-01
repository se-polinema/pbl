<?php

namespace App\Services;

use App\Enums\BlockStatus;
use App\Enums\DeliverableStatus;
use App\Enums\GateStatus;
use App\Enums\LogbookStatus;
use App\Enums\ProposalStatus;
use App\Models\ClassGroup;
use App\Models\Deliverable;
use App\Models\Enrollment;
use App\Models\Logbook;
use App\Models\Milestone;
use App\Models\MilestoneGate;
use App\Models\PblBlock;
use App\Models\ProjectProposal;
use App\Models\StudyProgram;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\Access\Scope;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * The overview of program coordinator, kaprodi and kajur (PRD-16, OVS-7 to
 * OVS-10): classes, then blocks, then teams, as plain data.
 *
 * It names every column it reads and never reads logbook text, assessment
 * answers or scores. The number of queries does not depend on the data.
 *
 * Definitions:
 * - A week is a seven-day period counted from the term's start date, as the
 *   milestone dates are. It is expected once it has ended, up to the length of
 *   the block's schedule, and only while the block is active, grading or
 *   completed.
 * - A student's week is submitted when it has a submitted or verified entry. A
 *   returned (rejected) entry and a draft do not count.
 * - A week is without review when it has a submitted entry that no lecturer has
 *   verified or returned.
 * - A member is behind when at least one expected week is not submitted.
 * - A milestone is done for a team when its gate is approved or, for a
 *   milestone without a gate, its deliverable is accepted.
 */
class OversightStats
{
    private const LOGBOOK_BLOCKS = [BlockStatus::Active, BlockStatus::Grading, BlockStatus::Completed];

    private const WAITING_PROPOSALS = [ProposalStatus::Submitted, ProposalStatus::UnderReview];

    public function __construct(private readonly Scope $scope) {}

    /**
     * @return array{classes: list<array>, outsideClasses: list<array>}
     */
    public function forUser(User $user, ?string $termId): array
    {
        $programIds = $this->scope->overseenPrograms(StudyProgram::query(), $user)->pluck('id');

        $classes = ClassGroup::query()
            ->join('study_programs', 'study_programs.id', '=', 'class_groups.study_program_id')
            ->whereIn('class_groups.study_program_id', $programIds)
            ->when($termId, fn ($q) => $q->where('class_groups.academic_term_id', $termId))
            ->orderBy('study_programs.code')
            ->orderBy('class_groups.name')
            ->get(['class_groups.id', 'class_groups.name', 'study_programs.code as program']);

        $blocks = PblBlock::query()
            ->join('academic_terms', 'academic_terms.id', '=', 'pbl_blocks.academic_term_id')
            ->join('schedule_templates', 'schedule_templates.id', '=', 'pbl_blocks.schedule_template_id')
            ->whereIn('pbl_blocks.study_program_id', $programIds)
            ->when($termId, fn ($q) => $q->where('pbl_blocks.academic_term_id', $termId))
            ->orderBy('pbl_blocks.name')
            ->get(['pbl_blocks.id', 'pbl_blocks.name', 'pbl_blocks.status', 'academic_terms.start_date', 'schedule_templates.total_weeks']);

        $blockIds = $blocks->modelKeys();
        $rows = $this->rows($blockIds);

        $teamRows = [];
        $nodes = [];
        $outside = [];

        foreach ($blocks as $block) {
            $weeks = $this->expectedWeeks($block);
            $students = $rows['students']->get($block->id, collect())->keyBy('user_id');
            $milestones = $rows['milestones']->get($block->id, collect());
            $proposers = $rows['proposals']->get($block->id, collect())->countBy('proposer_id');
            $teams = $rows['teams']->get($block->id, collect());
            $inTeam = [];

            foreach ($teams as $team) {
                // Only enrolled students count; a staff member listed in a team is not one.
                $members = $rows['members']->get($team->id, collect())
                    ->map(fn ($member) => $students->get($member->user_id))
                    ->filter()
                    ->sortBy('name')
                    ->values();
                $inTeam += array_fill_keys($members->pluck('user_id')->all(), true);

                $teamRows[$team->id] = $this->teamRow($team, $members, $weeks, $milestones, $proposers, $rows);
            }

            foreach ($classes as $class) {
                $ofClass = $students->where('class_group_id', $class->id);
                $classTeams = $teams->where('class_group_id', $class->id);

                if ($ofClass->isEmpty() && $classTeams->isEmpty()) {
                    continue;
                }

                $teamList = $classTeams->map(fn ($team) => $teamRows[$team->id])->values();
                $without = $ofClass->keys()->reject(fn ($id) => isset($inTeam[$id]));

                $nodes[$class->id][] = [
                    'id' => $block->id,
                    'name' => $block->name,
                    'students' => $ofClass->keys()->all(),
                    'withoutTeam' => $without->all(),
                    // Proposals of students without a team belong to the class too.
                    'proposals' => $proposers->only($ofClass->keys()->all())->sum(),
                    'teams' => $teamList->all(),
                ];
            }

            $loose = $teams->whereNull('class_group_id')
                ->map(fn ($team) => ['id' => $team->id, 'name' => $team->name])
                ->values()
                ->all();
            $others = $proposers->except($students->keys()->all())->sum();

            if ($loose !== [] || $others > 0) {
                $outside[] = ['id' => $block->id, 'name' => $block->name, 'proposalsWaiting' => $others, 'teams' => $loose];
            }
        }

        return [
            'classes' => $classes->map(fn ($class) => $this->classRow($class, collect($nodes[$class->id] ?? [])))->all(),
            'outsideClasses' => $outside,
        ];
    }

    /**
     * Everything below the blocks, one query per table, as plain rows: building
     * and casting thousands of models took longer than the queries. Statuses are
     * therefore the stored strings.
     *
     * @param  list<string>  $blockIds
     * @return array<string, Collection>
     */
    private function rows(array $blockIds): array
    {
        $teamIds = fn () => Team::query()->whereIn('pbl_block_id', $blockIds)->select('id');

        return [
            'students' => Enrollment::query()
                ->join('users', 'users.id', '=', 'enrollments.user_id')
                ->whereNull('users.deleted_at')
                ->whereIn('enrollments.pbl_block_id', $blockIds)
                ->toBase()
                ->get(['enrollments.pbl_block_id', 'enrollments.user_id', 'enrollments.class_group_id', 'users.name'])
                ->groupBy('pbl_block_id'),
            'teams' => Team::query()
                ->whereIn('pbl_block_id', $blockIds)
                ->orderBy('name')
                ->toBase()
                ->get(['id', 'pbl_block_id', 'class_group_id', 'name'])
                ->groupBy('pbl_block_id'),
            'members' => TeamMember::query()->whereIn('team_id', $teamIds())->toBase()->get(['team_id', 'user_id'])->groupBy('team_id'),
            'milestones' => Milestone::query()->whereIn('pbl_block_id', $blockIds)->toBase()->get(['id', 'pbl_block_id', 'is_gate'])->groupBy('pbl_block_id'),
            'logbooks' => Logbook::query()
                ->whereIn('team_id', $teamIds())
                ->whereIn('status', [LogbookStatus::Submitted, LogbookStatus::Verified])
                ->distinct()
                ->toBase()
                ->get(['team_id', 'user_id', 'week', 'status'])
                ->groupBy('team_id'),
            'deliverables' => Deliverable::query()->whereIn('team_id', $teamIds())->toBase()->get(['team_id', 'milestone_id', 'status'])->groupBy('team_id'),
            'gates' => MilestoneGate::query()->whereIn('team_id', $teamIds())->toBase()->get(['team_id', 'milestone_id', 'status'])->groupBy('team_id'),
            'proposals' => ProjectProposal::query()
                ->join('projects', 'projects.id', '=', 'project_proposals.project_id')
                ->whereNull('projects.deleted_at')
                ->whereIn('projects.pbl_block_id', $blockIds)
                ->whereIn('project_proposals.status', self::WAITING_PROPOSALS)
                ->toBase()
                ->get(['projects.pbl_block_id', 'project_proposals.proposer_id'])
                ->groupBy('pbl_block_id'),
        ];
    }

    private function expectedWeeks(PblBlock $block): int
    {
        if (! in_array($block->status, self::LOGBOOK_BLOCKS, true)) {
            return 0;
        }

        // start_date comes from the joined term, so it has no cast here.
        $days = Carbon::parse($block->start_date)->startOfDay()->diffInDays(today(), false);

        return max(0, min((int) $block->total_weeks, intdiv((int) $days, 7)));
    }

    private function teamRow(object $team, Collection $members, int $weeks, Collection $milestones, Collection $proposers, array $rows): array
    {
        $ids = $members->pluck('user_id')->all();
        $logbooks = $rows['logbooks']->get($team->id, collect())->whereIn('user_id', $ids);
        $handedIn = $logbooks->where('week', '<=', $weeks)->unique(fn ($l) => "{$l->user_id}:{$l->week}");
        $perMember = $handedIn->countBy('user_id');

        $deliverables = $rows['deliverables']->get($team->id, collect());
        $gates = $rows['gates']->get($team->id, collect());
        $approved = $gates->where('status', GateStatus::Approved->value)->pluck('milestone_id')->flip();
        $accepted = $deliverables->where('status', DeliverableStatus::Accepted->value)->pluck('milestone_id')->flip();

        return [
            'id' => $team->id,
            'name' => $team->name,
            'stats' => $this->stats([
                'students' => count($ids),
                'logbookSubmitted' => $handedIn->count(),
                'logbookExpected' => count($ids) * $weeks,
                'weeksWithoutReview' => $logbooks->where('status', LogbookStatus::Submitted->value)
                    ->unique(fn ($l) => "{$l->user_id}:{$l->week}")
                    ->count(),
                'deliverables' => $deliverables->countBy('status')->all(),
                'milestonesDone' => $milestones->filter(fn ($m) => $m->is_gate ? $approved->has($m->id) : $accepted->has($m->id))->count(),
                'milestonesTotal' => $milestones->count(),
                'gatesPending' => $gates->where('status', GateStatus::Pending->value)->count(),
                'proposalsWaiting' => $proposers->only($ids)->sum(),
            ]),
            'behind' => $weeks === 0 ? [] : $members
                ->filter(fn ($member) => $perMember->get($member->user_id, 0) < $weeks)
                ->pluck('name')
                ->all(),
        ];
    }

    /** A class over its blocks; a student in two blocks counts once. */
    private function classRow(ClassGroup $class, Collection $nodes): array
    {
        $blocks = $nodes->map(fn (array $node) => [
            'id' => $node['id'],
            'name' => $node['name'],
            'stats' => $this->sum(array_column($node['teams'], 'stats'), [
                'students' => count($node['students']),
                'teams' => count($node['teams']),
                'studentsWithoutTeam' => count($node['withoutTeam']),
                'proposalsWaiting' => $node['proposals'],
            ]),
            'teams' => $node['teams'],
        ]);

        return [
            'id' => $class->id,
            'name' => $class->name,
            'program' => $class->program,
            'stats' => $this->sum($blocks->pluck('stats')->all(), [
                'students' => $nodes->pluck('students')->flatten()->unique()->count(),
                'teams' => $blocks->sum('stats.teams'),
                'studentsWithoutTeam' => $nodes->pluck('withoutTeam')->flatten()->unique()->count(),
                'proposalsWaiting' => $blocks->sum('stats.proposalsWaiting'),
            ]),
            'blocks' => $blocks->all(),
        ];
    }

    /**
     * Adds up the work figures of the parts; the head counts are given.
     *
     * @param  list<array>  $parts
     */
    private function sum(array $parts, array $counts): array
    {
        $parts = collect($parts);
        $totals = [];

        foreach (['logbookSubmitted', 'logbookExpected', 'weeksWithoutReview', 'milestonesDone', 'milestonesTotal', 'gatesPending'] as $key) {
            $totals[$key] = $parts->sum($key);
        }

        $deliverables = [];
        foreach ($parts->pluck('deliverables') as $counted) {
            foreach ($counted as $status => $number) {
                $deliverables[$status] = ($deliverables[$status] ?? 0) + $number;
            }
        }

        return $this->stats($counts + $totals + ['deliverables' => $deliverables]);
    }

    /** No share while no week is expected: an empty figure is not zero (OVS-10). */
    private function stats(array $figures): array
    {
        return $figures + ['logbookShare' => $figures['logbookExpected'] > 0
            ? intdiv($figures['logbookSubmitted'] * 100, $figures['logbookExpected'])
            : null];
    }
}
