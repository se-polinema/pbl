<?php

namespace App\Services;

use App\Models\Defense;
use App\Models\DefenseScore;
use App\Models\Milestone;
use App\Models\Team;
use App\Models\User;

class DefenseService
{
    private const CRITERIA = [
        'presentation' => 30,
        'q_and_a'      => 25,
        'innovation'   => 25,
        'impact'       => 20,
    ];

    public function schedule(Team $team, Milestone $milestone, array $data): Defense
    {
        if (! $milestone->is_defense) {
            throw new \DomainException('Milestone is not a defense milestone.');
        }
        if ($milestone->pbl_block_id !== $team->pbl_block_id) {
            throw new \DomainException('Milestone does not belong to this team\'s block.');
        }

        return Defense::updateOrCreate(
            ['team_id' => $team->id, 'milestone_id' => $milestone->id],
            [
                'scheduled_at'     => $data['scheduled_at'],
                'location'         => $data['location'] ?? null,
                'duration_minutes' => $data['duration_minutes'] ?? 60,
                'panel_user_ids'   => $data['panel_user_ids'] ?? [],
                'status'           => 'scheduled',
            ]
        );
    }

    public function submitScore(Defense $defense, User $panelist, array $scores, ?string $notes = null): DefenseScore
    {
        foreach (array_keys(self::CRITERIA) as $key) {
            if (! isset($scores[$key]) || ! in_array((int) $scores[$key], [1, 2, 3, 4])) {
                throw new \DomainException("Score for '{$key}' must be 1–4.");
            }
        }

        $total = $this->computeScore($scores);

        return DefenseScore::updateOrCreate(
            ['defense_id' => $defense->id, 'panelist_id' => $panelist->id],
            [
                'scores'      => $scores,
                'total_score' => $total,
                'notes'       => $notes,
                'scored_at'   => now(),
            ]
        );
    }

    public function computeScore(array $scores): float
    {
        $totalWeight = array_sum(self::CRITERIA);
        $weighted    = 0.0;
        foreach (self::CRITERIA as $key => $weight) {
            $weighted += ($scores[$key] ?? 0) * $weight;
        }
        return round(($weighted / $totalWeight) * 25, 2);
    }

    public function setVerdict(Defense $defense, string $verdict, ?string $notes = null): Defense
    {
        if (! in_array($verdict, ['pass', 'revise', 'fail'])) {
            throw new \DomainException('Verdict must be pass, revise, or fail.');
        }
        if ($defense->scores()->count() === 0) {
            throw new \DomainException('No panel scores submitted yet.');
        }

        $defense->update([
            'verdict'       => $verdict,
            'verdict_notes' => $notes,
            'status'        => 'completed',
            'concluded_at'  => now(),
        ]);

        return $defense->fresh();
    }

    public function criteria(): array
    {
        return self::CRITERIA;
    }
}
