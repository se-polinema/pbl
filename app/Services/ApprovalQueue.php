<?php

namespace App\Services;

use App\Enums\ApprovalType;
use App\Enums\BlockStatus;
use App\Enums\GateStatus;
use App\Enums\MilestoneStatus;
use App\Enums\ProposalStatus;
use App\Enums\TeamStatus;
use App\Models\BlockLecturer;
use App\Models\ClassGroup;
use App\Models\Defense;
use App\Models\Enrollment;
use App\Models\Milestone;
use App\Models\MilestoneGate;
use App\Models\PblBlock;
use App\Models\ProjectProposal;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\Access\ClosedTerms;
use App\Support\Access\Scope;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * What waits on a coordinator in the selected term, over the blocks they
 * coordinate. The Approvals page, its menu count and the dashboard all come from
 * here, so that they cannot disagree. Rows are read plain and the number of
 * queries does not depend on the data.
 *
 * When an item is listed:
 * - proposals: submitted or under review.
 * - students: enrolled and in no team of the block, in a block that is taking
 *   proposals or running.
 * - milestones: "close" when open and past its due date; "open" when upcoming and
 *   the one before it is past its due date (the first one at once). Not in a
 *   block being set up or completed.
 * - defenses: an open defense milestone of a running or grading block, and a team
 *   without a defense for it.
 * - classes: a class of the block that no lecturer's assignment reaches.
 * - verdicts: a defense whose time has passed and that has no verdict. The block
 *   coordinator lecturer sets it (D65); here it is only followed up.
 */
class ApprovalQueue
{
    public const PER_PAGE = 25;

    public function __construct(private readonly Scope $scope, private readonly TermContext $terms) {}

    /** @return array<string, int> the number of items by ApprovalType value, and `total` */
    public function counts(User $user): array
    {
        $byType = $this->items($user)->countBy(fn (array $item) => $item['type']->value);
        $counts = [];

        foreach (ApprovalType::cases() as $type) {
            $counts[$type->value] = $byType->get($type->value, 0);
        }

        return $counts + ['total' => $byType->sum()];
    }

    /** @return LengthAwarePaginator<int, array> */
    public function page(User $user, ?ApprovalType $type, ?string $classGroupId, int $page, string $path): LengthAwarePaginator
    {
        $items = $this->items($user)
            ->when($type, fn (Collection $all) => $all->where('type', $type))
            ->when($classGroupId, fn (Collection $all) => $all->where('class.id', $classGroupId));

        // A decision can empty the last page; show the one before it.
        $page = max(1, min($page, (int) ceil($items->count() / self::PER_PAGE)));

        return new LengthAwarePaginator($items->forPage($page, self::PER_PAGE)->values(), $items->count(), self::PER_PAGE, $page, ['path' => $path]);
    }

    /** @return Collection<int, array{id: string, name: string}> the classes that have items, for the filter */
    public function classes(User $user, ?ApprovalType $type): Collection
    {
        return $this->items($user)
            ->when($type, fn (Collection $all) => $all->where('type', $type))
            ->pluck('class')->filter()->unique('id')->sortBy('name')->values();
    }

    /**
     * Every item, by type, then class and title. Kept for the request, which
     * asks for the list and the menu count.
     *
     * @return Collection<int, array{type: ApprovalType, key: string, title: string, block: array, class: ?array}>
     */
    public function items(User $user): Collection
    {
        $termId = $this->terms->currentId();
        $memo = "approvals:{$user->id}:{$termId}";
        $request = request();

        if ($request->route() && $request->attributes->has($memo)) {
            return $request->attributes->get($memo);
        }

        $items = $this->build($user, $termId);
        $request->attributes->set($memo, $items);

        return $items;
    }

    private function build(User $user, ?string $termId): Collection
    {
        $blocks = $this->scope->coordinatedBlocks(PblBlock::query(), $user)
            ->when($termId, fn ($q) => $q->where('academic_term_id', $termId))
            // Nothing of a closed term can be decided any more (D83).
            ->whereNotIn('academic_term_id', app(ClosedTerms::class)->ids())
            ->get(['id', 'name', 'status', 'coordinator_id', 'study_program_id', 'academic_term_id'])
            ->keyBy('id');

        if ($blocks->isEmpty()) {
            return collect();
        }

        $data = $this->rows($blocks);
        $order = array_flip(array_column(ApprovalType::cases(), 'value'));

        return collect([
            ...$this->proposals($blocks, $data),
            ...$this->students($blocks, $data),
            ...$this->milestones($blocks, $data),
            ...$this->defenses($blocks, $data),
            ...$this->uncoveredClasses($blocks, $data),
            ...$this->verdicts($blocks, $data),
        ])->sortBy([
            fn (array $a, array $b) => $order[$a['type']->value] <=> $order[$b['type']->value],
            // Items without a class last.
            fn (array $a, array $b) => [$a['class'] === null, $a['class']['name'] ?? '', $a['title'], $a['key']]
                <=> [$b['class'] === null, $b['class']['name'] ?? '', $b['title'], $b['key']],
        ])->values();
    }

    /** What several kinds of items read: classes, enrollments, teams, members and milestones. */
    private function rows(Collection $blocks): array
    {
        $blockIds = $blocks->keys()->all();
        $teams = Team::query()->whereIn('pbl_block_id', $blockIds)->orderBy('name')->toBase()
            ->get(['id', 'pbl_block_id', 'class_group_id', 'name', 'status', 'max_members']);

        return [
            'classes' => ClassGroup::query()
                ->whereIn('study_program_id', $blocks->pluck('study_program_id')->unique())
                ->toBase()
                ->get(['id', 'name'])
                ->keyBy('id'),
            'enrollments' => Enrollment::query()
                ->join('users', 'users.id', '=', 'enrollments.user_id')
                ->whereNull('users.deleted_at')
                ->whereIn('enrollments.pbl_block_id', $blockIds)
                ->toBase()
                ->get(['enrollments.pbl_block_id', 'enrollments.user_id', 'enrollments.class_group_id', 'users.name', 'users.nim']),
            'teams' => $teams->keyBy('id'),
            'members' => TeamMember::query()
                ->whereIn('team_id', Team::query()->whereIn('pbl_block_id', $blockIds)->select('id'))
                ->toBase()
                ->get(['team_id', 'user_id'])
                ->groupBy('team_id'),
            'milestones' => Milestone::query()->whereIn('pbl_block_id', $blockIds)->orderBy('sort_order')->orderBy('id')->toBase()
                ->get(['id', 'pbl_block_id', 'label', 'due_date', 'status', 'is_gate', 'is_defense']),
        ];
    }

    private function item(ApprovalType $type, string $key, string $title, PblBlock $block, ?string $classId, array $data, array $extra): array
    {
        $class = $classId ? $data['classes']->get($classId) : null;

        return [
            'type' => $type,
            'key' => "{$type->value}:{$key}",
            'title' => $title,
            'block' => ['id' => $block->id, 'name' => $block->name],
            'class' => $class ? ['id' => $class->id, 'name' => $class->name] : null,
        ] + $extra;
    }

    private function proposals(Collection $blocks, array $data): array
    {
        $classOf = $data['enrollments']->keyBy(fn ($row) => "{$row->pbl_block_id}:{$row->user_id}");

        return ProjectProposal::query()
            ->join('projects', 'projects.id', '=', 'project_proposals.project_id')
            ->join('users', 'users.id', '=', 'project_proposals.proposer_id')
            ->whereNull('projects.deleted_at')
            ->whereIn('projects.pbl_block_id', $blocks->keys())
            ->whereIn('project_proposals.status', [ProposalStatus::Submitted, ProposalStatus::UnderReview])
            ->toBase()
            ->get([
                'project_proposals.id', 'project_proposals.project_id', 'project_proposals.proposer_id', 'project_proposals.title',
                'project_proposals.description', 'project_proposals.problem_statement', 'project_proposals.submitted_at',
                'project_proposals.metadata',
                'projects.pbl_block_id', 'users.name as proposer',
            ])
            ->map(fn ($row) => $this->item(
                ApprovalType::Proposals,
                $row->id,
                $row->title,
                $blocks[$row->pbl_block_id],
                $classOf->get("{$row->pbl_block_id}:{$row->proposer_id}")?->class_group_id,
                $data,
                [
                    'proposalId' => $row->id,
                    'href' => route('projects.show', $row->project_id),
                    'proposer' => $row->proposer,
                    'date' => $this->date($row->submitted_at),
                    'description' => $row->description,
                    'problem' => $row->problem_statement,
                    // What was asked for before this version was submitted.
                    'asked' => array_column(json_decode($row->metadata ?? '[]', true)['revisions'] ?? [], 'notes'),
                ],
            ))
            ->all();
    }

    private function students(Collection $blocks, array $data): array
    {
        $taken = [];
        foreach ($data['members'] as $teamId => $members) {
            foreach ($members as $member) {
                $taken["{$data['teams'][$teamId]->pbl_block_id}:{$member->user_id}"] = true;
            }
        }

        // The teams assignMember() would accept from a coordinator: not completed
        // and not full. Only coordinated blocks are listed here.
        $open = $data['teams']
            ->filter(fn ($team) => $team->status !== TeamStatus::Completed->value
                && $data['members']->get($team->id, collect())->count() < $team->max_members)
            ->groupBy(fn ($team) => "{$team->pbl_block_id}:{$team->class_group_id}");

        return $data['enrollments']
            ->filter(fn ($row) => in_array($blocks[$row->pbl_block_id]->status, [BlockStatus::Proposal, BlockStatus::Active], true)
                && ! isset($taken["{$row->pbl_block_id}:{$row->user_id}"]))
            ->map(fn ($row) => $this->item(
                ApprovalType::Students,
                "{$row->pbl_block_id}:{$row->user_id}",
                $row->name ?: $row->nim ?: '(no name yet)',
                $blocks[$row->pbl_block_id],
                $row->class_group_id,
                $data,
                [
                    'userId' => $row->user_id,
                    'nim' => $row->nim,
                    'teams' => $open->get("{$row->pbl_block_id}:{$row->class_group_id}", collect())
                        ->map(function ($team) use ($data) {
                            $active = $team->status === TeamStatus::Active->value;
                            $size = "{$data['members']->get($team->id, collect())->count()}/{$team->max_members}";

                            return [
                                'value' => $team->id,
                                'label' => "{$team->name} ({$size}".($active ? ', active)' : ')'),
                            ] + ($active ? ['needsReason' => true] : []);
                        })
                        ->values()
                        ->all(),
                ],
            ))
            ->values()
            ->all();
    }

    private function milestones(Collection $blocks, array $data): array
    {
        $running = [BlockStatus::Proposal, BlockStatus::Active, BlockStatus::Grading];
        $today = today()->toDateString();
        $past = fn ($milestone) => $milestone->due_date !== null && substr($milestone->due_date, 0, 10) < $today;
        $approved = MilestoneGate::query()
            ->whereIn('team_id', $data['teams']->keys())
            ->where('status', GateStatus::Approved)
            ->selectRaw('milestone_id, count(*) as number')
            ->groupBy('milestone_id')
            ->toBase()
            ->pluck('number', 'milestone_id');
        $teamsOfBlock = $data['teams']->countBy('pbl_block_id');
        $items = [];

        foreach ($data['milestones']->groupBy('pbl_block_id') as $blockId => $milestones) {
            $block = $blocks[$blockId];

            if (! in_array($block->status, $running, true)) {
                continue;
            }

            $previous = null;

            foreach ($milestones as $milestone) {
                $action = match (true) {
                    $milestone->status === MilestoneStatus::Open->value && $past($milestone) => 'close',
                    $milestone->status === MilestoneStatus::Upcoming->value && ($previous === null || $past($previous)) => 'open',
                    default => null,
                };
                $previous = $milestone;

                if ($action === null) {
                    continue;
                }

                $items[] = $this->item(ApprovalType::Milestones, $milestone->id, $milestone->label, $block, null, $data, [
                    'milestoneId' => $milestone->id,
                    'href' => route('milestones.show', $milestone->id),
                    'action' => $action,
                    'date' => $this->date($milestone->due_date),
                    // Teams whose gate stands in the way of closing.
                    'unapproved' => $action === 'close' && $milestone->is_gate
                        ? max(0, $teamsOfBlock->get($blockId, 0) - (int) $approved->get($milestone->id, 0))
                        : 0,
                ]);
            }
        }

        return $items;
    }

    private function defenses(Collection $blocks, array $data): array
    {
        $open = $data['milestones']->filter(fn ($milestone) => $milestone->is_defense
            && $milestone->status === MilestoneStatus::Open->value
            && in_array($blocks[$milestone->pbl_block_id]->status, [BlockStatus::Active, BlockStatus::Grading], true));

        $scheduled = Defense::query()->whereIn('milestone_id', $open->pluck('id'))->toBase()->get(['team_id', 'milestone_id'])
            ->mapWithKeys(fn ($row) => ["{$row->team_id}:{$row->milestone_id}" => true]);

        return $open->flatMap(fn ($milestone) => $data['teams']
            ->where('pbl_block_id', $milestone->pbl_block_id)
            // A team without members has no one to defend.
            ->filter(fn ($team) => $data['members']->has($team->id) && ! $scheduled->has("{$team->id}:{$milestone->id}"))
            ->map(fn ($team) => $this->item(
                ApprovalType::Defenses,
                "{$team->id}:{$milestone->id}",
                $team->name,
                $blocks[$milestone->pbl_block_id],
                $team->class_group_id,
                $data,
                ['href' => route('defense.show', [$team->id, $milestone->id]), 'milestone' => $milestone->label],
            ))
            ->values())
            ->all();
    }

    private function uncoveredClasses(Collection $blocks, array $data): array
    {
        $current = $blocks->filter(fn (PblBlock $block) => $block->status !== BlockStatus::Completed);

        $assignments = BlockLecturer::with('classGroups:id')
            ->whereIn('pbl_block_id', $current->keys())
            ->whereHas('user', fn ($user) => $user->role('lecturer'))
            ->get()
            ->groupBy('pbl_block_id');
        // A block's coordinator lecturer has every class, listed as a lecturer or not.
        $coordinators = User::role('lecturer')->whereKey($current->pluck('coordinator_id')->filter()->unique())->pluck('id')->flip();

        return $current->flatMap(function (PblBlock $block) use ($data, $assignments, $coordinators) {
            $ofBlock = $assignments->get($block->id, collect());

            if (($block->coordinator_id && $coordinators->has($block->coordinator_id))
                || $ofBlock->contains(fn (BlockLecturer $a) => $a->is_coordinator || $a->classGroups->isEmpty())) {
                return [];
            }

            $covered = $ofBlock->flatMap->classGroups->pluck('id')->flip();

            return $data['enrollments']->where('pbl_block_id', $block->id)
                ->concat($data['teams']->where('pbl_block_id', $block->id))
                ->pluck('class_group_id')
                ->filter()
                ->unique()
                ->reject(fn (string $classId) => $covered->has($classId))
                ->map(fn (string $classId) => $this->item(
                    ApprovalType::Classes,
                    "{$block->id}:{$classId}",
                    $data['classes'][$classId]->name,
                    $block,
                    $classId,
                    $data,
                    ['href' => route('blocks.show', $block->id)],
                ));
        })->values()->all();
    }

    private function verdicts(Collection $blocks, array $data): array
    {
        return Defense::query()
            ->whereIn('team_id', $data['teams']->keys())
            ->whereNull('verdict')
            ->where('scheduled_at', '<', now())
            ->toBase()
            ->get(['id', 'team_id', 'milestone_id', 'scheduled_at'])
            ->map(function ($row) use ($blocks, $data) {
                $team = $data['teams'][$row->team_id];

                return $this->item(ApprovalType::Verdicts, $row->id, $team->name, $blocks[$team->pbl_block_id], $team->class_group_id, $data, [
                    'href' => route('defense.show', [$row->team_id, $row->milestone_id]),
                    'date' => $this->date($row->scheduled_at),
                ]);
            })
            ->all();
    }

    private function date(?string $value): ?string
    {
        return $value ? Carbon::parse($value)->format('d M Y') : null;
    }
}
