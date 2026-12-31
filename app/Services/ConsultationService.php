<?php

namespace App\Services;

use App\Enums\ConsultationStatus;
use App\Models\Consultation;
use App\Models\Milestone;
use App\Models\Team;
use App\Models\User;

class ConsultationService
{
    public function schedule(Team $team, User $lecturer, Milestone $milestone, array $data): Consultation
    {
        $consultation = Consultation::create([
            'team_id'      => $team->id,
            'lecturer_id'  => $lecturer->id,
            'requested_by_id' => $data['requested_by_id'] ?? $lecturer->id,
            'milestone_id' => $milestone->id,
            'scheduled_at' => $data['scheduled_at'],
            'topic'        => $data['topic'],
            'status'       => ConsultationStatus::Scheduled,
        ]);

        foreach ($team->users as $member) {
            $member->notify(new \App\Notifications\ConsultationScheduled($consultation));
        }

        return $consultation;
    }

    public function markHeld(Consultation $consultation, array $data): Consultation
    {
        $consultation->update([
            'status'           => ConsultationStatus::Held,
            'held_at'          => $data['held_at'] ?? now(),
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'notes'            => $data['notes'] ?? null,
            'action_items'     => $data['action_items'] ?? [],
        ]);

        return $consultation->fresh();
    }

    public function cancel(Consultation $consultation): Consultation
    {
        $consultation->update(['status' => ConsultationStatus::Cancelled]);
        return $consultation->fresh();
    }
}
