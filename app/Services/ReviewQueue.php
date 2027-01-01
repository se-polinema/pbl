<?php

namespace App\Services;

use App\Enums\DeliverableStatus;
use App\Enums\GateStatus;
use App\Enums\LogbookStatus;
use App\Enums\ReviewType;
use App\Models\ClassGroup;
use App\Models\Deliverable;
use App\Models\Logbook;
use App\Models\MilestoneGate;
use App\Models\Team;
use App\Models\User;
use App\Support\LogbookPresenter;
use App\Support\Access\ClosedTerms;
use App\Support\Access\Scope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The work waiting for a lecturer in the selected semester. The queue page, the
 * menu count and the lecturer's dashboard figures all come from here, so that
 * they cannot disagree. The number of queries does not depend on the data.
 */
class ReviewQueue
{
    public const TEAMS_PER_PAGE = 10;

    /** A deliverable handed in can be reviewed whether or not it is marked as under review. */
    public const DELIVERABLE_STATUSES = [DeliverableStatus::Submitted, DeliverableStatus::UnderReview];

    public function __construct(private readonly Scope $scope, private readonly TermContext $terms) {}

    /** @return array<string, int> the number of waiting items by ReviewType value, and `total` */
    public function counts(User $user): array
    {
        $teams = fn () => $this->teams($user)->select('teams.id');
        $counts = [];

        foreach (ReviewType::cases() as $type) {
            $counts[$type->value] = $user->isLecturer()
                ? $this->waiting($type, $user)->whereIn('team_id', $this->open($teams()))->count()
                : 0;
        }

        return $counts + ['total' => array_sum($counts)];
    }

    /** The teams of the user's classes in the selected semester. */
    public function teamCount(User $user): int
    {
        return $this->teams($user)->count();
    }

    /**
     * The teams with waiting work, by class and name.
     *
     * @return LengthAwarePaginator<int, Team>
     */
    public function page(User $user, ?ReviewType $type, ?string $classGroupId, int $page = 1): LengthAwarePaginator
    {
        $query = $this->withWaiting($this->teams($user), $type, $user)
            ->leftJoin('class_groups', 'class_groups.id', '=', 'teams.class_group_id')
            ->when($classGroupId, fn ($q) => $q->where('teams.class_group_id', $classGroupId))
            // Teams without a class last, on SQLite and PostgreSQL alike.
            ->orderByRaw('CASE WHEN class_groups.name IS NULL THEN 1 ELSE 0 END')
            ->orderBy('class_groups.name')
            ->orderBy('teams.name')
            ->orderBy('teams.id')
            ->select('teams.*', 'class_groups.name as class_name');

        $teams = (clone $query)->paginate(self::TEAMS_PER_PAGE, page: $page);

        // A decision can empty the last page; show the one before it.
        return $teams->isEmpty() && $page > 1
            ? $query->paginate(self::TEAMS_PER_PAGE, page: $teams->lastPage())
            : $teams;
    }

    /** @return Collection<int, ClassGroup> the classes that have waiting work, for the filter */
    public function classes(User $user, ?ReviewType $type): Collection
    {
        return ClassGroup::query()
            ->whereIn('id', $this->withWaiting($this->teams($user), $type, $user)->select('teams.class_group_id'))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * The waiting items of the given teams, oldest first within each.
     *
     * @param  list<string>  $teamIds
     * @return Collection<string, Collection<int, array{type: ReviewType, at: mixed, model: Logbook|Deliverable|MilestoneGate}>>
     */
    public function items(User $user, array $teamIds, ?ReviewType $type): Collection
    {
        $items = collect();

        foreach ($type ? [$type] : ReviewType::cases() as $case) {
            [$with, $since] = match ($case) {
                ReviewType::Logbooks => [['user', 'milestone:id,label', ...LogbookPresenter::RELATIONS], 'submitted_at'],
                ReviewType::Deliverables => [['milestone:id,label'], 'submitted_at'],
                ReviewType::Gates => [['milestone:id,label'], 'created_at'],
            };

            $items = $items->concat($this->waiting($case, $user)->whereIn('team_id', $teamIds)->with($with)->get()
                ->map(fn ($model) => ['type' => $case, 'at' => $model->{$since} ?? $model->created_at, 'model' => $model]));
        }

        return $items->sortBy([['at', 'asc'], ['model.id', 'asc']])->groupBy('model.team_id');
    }

    /** The teams the user reviews in the selected semester. */
    private function teams(User $user): Builder
    {
        $termId = $this->terms->currentId();

        return $this->scope->reviewableTeams(Team::query(), $user)
            ->when($termId, fn ($q) => $q->forTerm($termId));
    }

    private function withWaiting(Builder $teams, ?ReviewType $type, User $user): Builder
    {
        return $this->open($teams)->where(function (Builder $any) use ($type, $user) {
            foreach ($type ? [$type] : ReviewType::cases() as $case) {
                $any->orWhereIn('teams.id', $this->waiting($case, $user)->select('team_id'));
            }
        });
    }

    /** Nothing waits in a closed term: it can no longer be decided (D83). */
    private function open(Builder $teams): Builder
    {
        $closed = app(ClosedTerms::class)->ids();

        return $closed === [] ? $teams : $teams->whereHas('block', fn ($block) => $block->whereNotIn('academic_term_id', $closed));
    }

    /**
     * A logbook week waits for a lecturer while it is submitted and they have not
     * reviewed its current version.
     */
    private function waiting(ReviewType $type, User $user): Builder
    {
        return match ($type) {
            ReviewType::Logbooks => Logbook::query()->where('status', LogbookStatus::Submitted)
                ->whereNotExists(fn ($review) => $review->from('logbook_reviews')
                    ->whereColumn('logbook_reviews.logbook_id', 'logbooks.id')
                    ->whereColumn('logbook_reviews.version', 'logbooks.version')
                    ->where('logbook_reviews.reviewer_id', $user->id))
                // Not those of a member who left the team for leave (PRD-17).
                ->whereNot(fn ($former) => $former->ofFormerMember()),
            ReviewType::Deliverables => Deliverable::query()->whereIn('status', self::DELIVERABLE_STATUSES),
            ReviewType::Gates => MilestoneGate::query()->where('status', GateStatus::Pending),
        };
    }
}
