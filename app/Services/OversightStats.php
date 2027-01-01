<?php

namespace App\Services;

use App\Enums\BlockStatus;
use App\Enums\DeliverableStatus;
use App\Enums\GateStatus;
use App\Enums\ProposalStatus;
use App\Models\BlockCalendarException;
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
use App\Support\BlockCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The overview of program coordinator, kaprodi and kajur (PRD-16, OVS-7 to
 * OVS-10) as a tree of plain data: department, study program, level (Tingkat),
 * class, block and team. Every node has the same figures, summed from its
 * children; a student counts once however many blocks they are in.
 *
 * It names every column it reads and never reads logbook text, assessment
 * answers or scores. The number of queries does not depend on the data.
 *
 * Definitions:
 * - A week is a week of the block calendar (Monday to Sunday). It is expected
 *   once it has ended, unless the coordinator marked all its days as without
 *   scheduled activity, and only while the block is active, grading or
 *   completed.
 * - A student's week is submitted when its logbook is submitted or verified. One
 *   awaiting revision and a draft do not count.
 * - A week is without review when it is submitted and no lecturer has reviewed
 *   its current version.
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
     * `scope` is the level the viewer oversees and the overview opens at.
     *
     * @return array{scope: string, tree: list<array>, outsideClasses: list<array>}
     */
    public function forUser(User $user, ?string $termId): array
    {
        $programs = $this->scope->overseenPrograms(StudyProgram::query(), $user)
            ->join('departments', 'departments.id', '=', 'study_programs.department_id')
            ->orderBy('departments.name')
            ->orderBy('study_programs.code')
            ->toBase()
            ->get(['study_programs.id', 'study_programs.code', 'study_programs.name', 'study_programs.department_id', 'departments.name as department']);
        $programIds = $programs->pluck('id')->all();

        $classes = ClassGroup::query()
            ->whereIn('study_program_id', $programIds)
            ->when($termId, fn ($q) => $q->where('academic_term_id', $termId))
            ->orderBy('name')
            ->get(['id', 'study_program_id', 'name', 'level']);

        $blocks = PblBlock::query()
            ->join('academic_terms', 'academic_terms.id', '=', 'pbl_blocks.academic_term_id')
            ->join('schedule_templates', 'schedule_templates.id', '=', 'pbl_blocks.schedule_template_id')
            ->whereIn('pbl_blocks.study_program_id', $programIds)
            ->when($termId, fn ($q) => $q->where('pbl_blocks.academic_term_id', $termId))
            ->orderBy('pbl_blocks.name')
            ->get(['pbl_blocks.id', 'pbl_blocks.name', 'pbl_blocks.status', 'academic_terms.start_date', 'schedule_templates.total_weeks']);

        $blockIds = $blocks->modelKeys();
        $rows = $this->rows($blockIds);

        $exceptions = BlockCalendarException::whereIn('pbl_block_id', $blockIds)->get()->groupBy('pbl_block_id')
            ->map(fn (Collection $ofBlock) => $ofBlock->map(fn ($e) => [
                'from' => $e->date_from->toDateString(), 'to' => $e->date_to->toDateString(), 'label' => $e->label,
            ]));

        $teamRows = [];
        $nodes = [];
        $outside = [];

        foreach ($blocks as $block) {
            $weeks = $this->expectedWeeks($block, $exceptions->get($block->id, collect()));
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
            'scope' => $user->hasRole('kajur') ? 'department' : 'program',
            // A term without classes has nothing to show for any program.
            'tree' => $classes->isEmpty() ? [] : $this->tree($programs, $classes, $nodes),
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
                ->whereIn('status', LogbookStats::COUNTED)
                ->toBase()
                ->get(['team_id', 'user_id', 'week_start'])
                ->groupBy('team_id'),
            'unreviewed' => Logbook::query()
                ->awaitingFirstReview()
                ->whereIn('team_id', $teamIds())
                ->toBase()
                ->get(['team_id', 'user_id'])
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

    /** @return array<string, int> the Mondays (Y-m-d) of the weeks expected by now, as keys */
    private function expectedWeeks(PblBlock $block, Collection $exceptions): array
    {
        if (! in_array($block->status, self::LOGBOOK_BLOCKS, true)) {
            return [];
        }

        // start_date comes from the joined term, so it has no cast here.
        $calendar = new BlockCalendar(CarbonImmutable::parse(substr($block->start_date, 0, 10)), (int) $block->total_weeks, $exceptions, collect());
        $today = CarbonImmutable::today();

        return collect($calendar->weeks())
            ->filter(fn (CarbonImmutable $monday) => $monday->addDays(6)->lt($today) && $calendar->isRequired($monday))
            ->mapWithKeys(fn (CarbonImmutable $monday, int $i) => [$monday->toDateString() => $i])
            ->all();
    }

    private function teamRow(object $team, Collection $members, array $weeks, Collection $milestones, Collection $proposers, array $rows): array
    {
        $ids = $members->pluck('user_id')->all();
        $logbooks = $rows['logbooks']->get($team->id, collect())->whereIn('user_id', $ids);
        $handedIn = $logbooks->filter(fn ($l) => isset($weeks[substr($l->week_start, 0, 10)]));
        $perMember = $handedIn->countBy('user_id');

        $deliverables = $rows['deliverables']->get($team->id, collect());
        $gates = $rows['gates']->get($team->id, collect());
        $approved = $gates->where('status', GateStatus::Approved->value)->pluck('milestone_id')->flip();
        $accepted = $deliverables->where('status', DeliverableStatus::Accepted->value)->pluck('milestone_id')->flip();

        return [
            'kind' => 'team',
            'id' => $team->id,
            'name' => $team->name,
            'stats' => $this->stats([
                'students' => count($ids),
                'logbookSubmitted' => $handedIn->count(),
                'logbookExpected' => count($ids) * count($weeks),
                'weeksWithoutReview' => $rows['unreviewed']->get($team->id, collect())->whereIn('user_id', $ids)->count(),
                'deliverables' => $deliverables->countBy('status')->all(),
                'milestonesDone' => $milestones->filter(fn ($m) => $m->is_gate ? $approved->has($m->id) : $accepted->has($m->id))->count(),
                'milestonesTotal' => $milestones->count(),
                'gatesPending' => $gates->where('status', GateStatus::Pending->value)->count(),
                'proposalsWaiting' => $proposers->only($ids)->sum(),
            ]),
            'behind' => $weeks === [] ? [] : $members
                ->filter(fn ($member) => $perMember->get($member->user_id, 0) < count($weeks))
                ->pluck('name')
                ->all(),
        ];
    }

    /** @param  array<string, list<array>>  $blockNodes  by class id */
    private function tree(Collection $programs, Collection $classes, array $blockNodes): array
    {
        $ofProgram = $classes->groupBy('study_program_id');

        return $programs->groupBy('department_id')->map(fn (Collection $inDepartment, $departmentId) => $this->branch(
            ['kind' => 'department', 'id' => $departmentId, 'name' => $inDepartment->first()->department],
            $inDepartment->map(fn ($program) => $this->branch(
                ['kind' => 'program', 'id' => $program->id, 'name' => $program->name],
                $ofProgram->get($program->id, collect())
                    // Classes without a level come last.
                    ->groupBy(fn (ClassGroup $class) => $class->level ?? 'none')
                    ->sortKeys()
                    ->map(fn (Collection $ofLevel, $level) => $this->branch(
                        [
                            'kind' => 'level',
                            'id' => "{$program->id}:{$level}",
                            'name' => $level === 'none' ? 'No level' : "Tingkat {$level}",
                        ],
                        $ofLevel->map(fn (ClassGroup $class) => $this->branch(
                            ['kind' => 'class', 'id' => $class->id, 'name' => $class->name],
                            array_map($this->blockBranch(...), $blockNodes[$class->id] ?? []),
                        )),
                    ))
                    ->values(),
            )),
        ))
            ->values()
            ->map(fn (array $department) => $department['node'])
            ->all();
    }

    /**
     * A node over its children. The students are handed up as sets, so that one
     * who is in two blocks counts once at every level above.
     *
     * @return array{node: array, students: array<string, true>, without: array<string, true>}
     */
    private function branch(array $node, iterable $children): array
    {
        $children = collect($children)->values();
        $students = $children->reduce(fn (array $all, array $child) => $all + $child['students'], []);
        $without = $children->reduce(fn (array $all, array $child) => $all + $child['without'], []);
        $stats = $children->pluck('node.stats');

        return [
            'node' => $node + [
                'stats' => $this->sum($stats->all(), [
                    'students' => count($students),
                    'teams' => $stats->sum('teams'),
                    'studentsWithoutTeam' => count($without),
                    'proposalsWaiting' => $stats->sum('proposalsWaiting'),
                ]),
                'children' => $children->pluck('node')->all(),
            ],
            'students' => $students,
            'without' => $without,
        ];
    }

    /** One block of one class, over the teams of that class. */
    private function blockBranch(array $block): array
    {
        return [
            'node' => [
                'kind' => 'block',
                'id' => $block['id'],
                'name' => $block['name'],
                'stats' => $this->sum(array_column($block['teams'], 'stats'), [
                    'students' => count($block['students']),
                    'teams' => count($block['teams']),
                    'studentsWithoutTeam' => count($block['withoutTeam']),
                    'proposalsWaiting' => $block['proposals'],
                ]),
                'children' => $block['teams'],
            ],
            'students' => array_fill_keys($block['students'], true),
            'without' => array_fill_keys($block['withoutTeam'], true),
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
