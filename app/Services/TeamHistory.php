<?php

namespace App\Services;

use App\Models\FormerTeamMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Who was in a team together before, from the current and former members of
 * every team (PRD-17). It informs whoever forms teams and blocks nothing.
 * The number of queries does not depend on the data.
 */
class TeamHistory
{
    /**
     * The teams that two or more of the students were in, newest term first.
     *
     * @param  list<string>  $userIds
     * @return Collection<string, array{team: string, term: string, users: array<string, string>}> by team id; users are id => name
     */
    public function shared(array $userIds): Collection
    {
        $rows = TeamMember::whereIn('user_id', $userIds)->toBase()->get(['team_id', 'user_id'])
            ->concat(FormerTeamMember::whereIn('user_id', $userIds)->toBase()->get(['team_id', 'user_id']))
            ->groupBy('team_id')
            ->map(fn (Collection $members) => $members->pluck('user_id')->unique())
            ->filter(fn (Collection $members) => $members->count() > 1);

        $names = User::whereKey($rows->flatten()->unique()->all())->pluck('name', 'id');

        return Team::with('block.academicTerm')->whereKey($rows->keys()->all())->get()
            ->filter(fn (Team $team) => $team->block?->academicTerm !== null)
            ->sortBy([['block.academicTerm.start_date', 'desc'], ['name', 'asc']])
            ->keyBy('id')
            ->map(fn (Team $team) => [
                'team' => $team->name,
                'term' => $team->block->academicTerm->label,
                'users' => $rows[$team->id]
                    ->mapWithKeys(fn (string $id) => [$id => $names[$id] ?? '(no name yet)'])
                    ->sort()
                    ->all(),
            ]);
    }

    /**
     * What a student shares with the others, one line per earlier team.
     *
     * @param  Collection<string, array>  $shared  of shared(), over all the students concerned
     * @param  list<string>  $others
     * @return list<string>
     */
    public function notes(Collection $shared, string $userId, array $others, string $exceptTeamId): array
    {
        return $shared->except($exceptTeamId)
            ->filter(fn (array $earlier) => isset($earlier['users'][$userId]))
            ->map(function (array $earlier) use ($others) {
                $names = array_intersect_key($earlier['users'], array_flip($others));

                return $names === [] ? null : implode(', ', $names)." in {$earlier['team']} ({$earlier['term']})";
            })
            ->filter()
            ->values()
            ->all();
    }
}
