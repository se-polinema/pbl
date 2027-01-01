<?php

namespace App\Http\Resources\User;

use App\Models\PblBlock;
use App\Models\Team;
use App\Models\User;
use App\Support\Access\Scope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Picks the resource for each user a page sends, from who is looking (SEC-20):
 * identifiers go to the user themselves, to those who read the whole block, and
 * between members of the given team. Everyone else gets name and avatar.
 */
class UserPresenter
{
    /** @param list<string> $teammateIds */
    private function __construct(
        private User $viewer,
        private bool $readsBlock,
        private array $teammateIds,
    ) {}

    public static function for(User $viewer, ?PblBlock $block = null, ?Team $team = null): self
    {
        $scope = app(Scope::class);

        return new self(
            $viewer,
            $block !== null && $scope->readsBlock($viewer, $block),
            $team !== null && $scope->isTeamMember($viewer, $team) ? $team->members()->pluck('user_id')->all() : [],
        );
    }

    /** A collection, so that it can stand in for a loaded relation. */
    public function present(?User $user): ?Collection
    {
        if ($user === null) {
            return null;
        }

        $identified = $this->readsBlock || $user->id === $this->viewer->id
            || in_array($user->id, $this->teammateIds, true);

        return collect(($identified ? new MemberUserResource($user) : new PublicUserResource($user))->resolve());
    }

    /** @return Collection<int, Collection> */
    public function many(iterable $users): Collection
    {
        return collect($users)->map($this->present(...))->values();
    }

    /**
     * Replaces the loaded user relations at the given dot paths with their
     * resource. Call it last: afterwards they are no longer models.
     */
    public function on(Model|iterable|null $target, string ...$paths): void
    {
        foreach ($target instanceof Model ? [$target] : ($target ?? []) as $model) {
            foreach ($paths as $path) {
                [$relation, $rest] = array_pad(explode('.', $path, 2), 2, null);

                if (! $model->relationLoaded($relation)) {
                    continue;
                }

                $related = $model->getRelation($relation);

                if ($rest !== null) {
                    $this->on($related, $rest);
                } elseif ($related instanceof User) {
                    $model->setRelation($relation, $this->present($related));
                } elseif ($related instanceof \Illuminate\Database\Eloquent\Collection) {
                    $model->setRelation($relation, $related->toBase()->map($this->present(...)));
                }
            }
        }
    }
}
