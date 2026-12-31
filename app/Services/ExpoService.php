<?php

namespace App\Services;

use App\Enums\ExpoFeedbackType;
use App\Models\ExpoFeedback;
use App\Models\Team;
use App\Models\User;

class ExpoService
{
    public function submitVisitorFeedback(Team $team, array $data, ?User $user = null): ExpoFeedback
    {
        if (! isset($data['rating']) || $data['rating'] < 1 || $data['rating'] > 5) {
            throw new \DomainException('Rating must be between 1 and 5.');
        }

        return ExpoFeedback::create([
            'team_id'      => $team->id,
            'user_id'      => $user?->id,
            'visitor_name' => $data['visitor_name'] ?? null,
            'organization' => $data['organization'] ?? null,
            'type'         => ExpoFeedbackType::Visitor,
            'rating'       => $data['rating'],
            'comment'      => $data['comment'] ?? null,
            'submitted_at' => now(),
        ]);
    }

    public function submitIndustryFeedback(Team $team, array $data): ExpoFeedback
    {
        if (! isset($data['rating']) || $data['rating'] < 1 || $data['rating'] > 5) {
            throw new \DomainException('Rating must be between 1 and 5.');
        }
        if (empty($data['organization'])) {
            throw new \DomainException('Organization is required for industry feedback.');
        }

        return ExpoFeedback::create([
            'team_id'      => $team->id,
            'user_id'      => null,
            'visitor_name' => $data['contact_name'] ?? null,
            'organization' => $data['organization'],
            'type'         => ExpoFeedbackType::Industry,
            'rating'       => $data['rating'],
            'comment'      => $data['comment'] ?? null,
            'responses'    => $data['responses'] ?? null,
            'entered_by_id' => $data['entered_by_id'] ?? null,
            'submitted_at' => now(),
        ]);
    }

    public function averageRating(Team $team): float
    {
        return round($team->expoFeedbacks()->avg('rating') ?? 0.0, 2);
    }
}
