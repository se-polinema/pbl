<?php

namespace App\Services;

use App\Enums\FeedbackStatus;
use App\Enums\GateStatus;
use App\Enums\MilestoneStatus;
use App\Models\ChecklistItem;
use App\Models\Milestone;
use App\Models\MilestoneFeedback;
use App\Models\MilestoneGate;
use App\Models\Team;
use App\Models\TeamChecklistCompletion;
use App\Models\User;

class MilestoneService
{
    public function openMilestone(Milestone $milestone): Milestone
    {
        $milestone->update(['status' => MilestoneStatus::Open]);

        if ($milestone->is_gate) {
            $teams = $milestone->pblBlock->teams()->get();
            foreach ($teams as $team) {
                MilestoneGate::firstOrCreate(
                    ['milestone_id' => $milestone->id, 'team_id' => $team->id],
                    ['status' => GateStatus::Pending]
                );
            }
        }

        return $milestone->refresh();
    }

    public function closeMilestone(Milestone $milestone): Milestone
    {
        if ($milestone->is_gate) {
            $teams = $milestone->pblBlock->teams()->get();
            $unapproved = 0;

            foreach ($teams as $team) {
                $gate = MilestoneGate::where('milestone_id', $milestone->id)
                    ->where('team_id', $team->id)
                    ->first();

                if (!$gate || $gate->status !== GateStatus::Approved) {
                    $unapproved++;
                }
            }

            if ($unapproved > 0) {
                throw new \DomainException(
                    "Milestone tidak dapat ditutup: {$unapproved} tim belum disetujui."
                );
            }
        }

        $milestone->update(['status' => MilestoneStatus::Closed]);

        return $milestone->refresh();
    }

    public function approveGate(MilestoneGate $gate, User $approver, ?string $notes = null): MilestoneGate
    {
        if (!$approver->hasAnyRole(['lecturer', 'program_coordinator', 'kaprodi', 'kajur'])) {
            throw new \DomainException('Hanya dosen atau koordinator yang dapat menyetujui gate milestone.');
        }

        $gate->update([
            'status'         => GateStatus::Approved,
            'approved_by_id' => $approver->id,
            'approved_at'    => now(),
            'notes'          => $notes,
        ]);

        return $gate->refresh();
    }

    public function rejectGate(MilestoneGate $gate, User $approver, ?string $notes = null): MilestoneGate
    {
        if (!$approver->hasAnyRole(['lecturer', 'program_coordinator', 'kaprodi', 'kajur'])) {
            throw new \DomainException('Hanya dosen atau koordinator yang dapat menolak gate milestone.');
        }

        $gate->update([
            'status'         => GateStatus::Rejected,
            'approved_by_id' => $approver->id,
            'approved_at'    => now(),
            'notes'          => $notes,
        ]);

        return $gate->refresh();
    }

    public function checklistProgress(Milestone $milestone, Team $team): array
    {
        $template = $milestone->template;
        if (!$template) {
            return ['total' => 0, 'completed' => 0, 'percent' => 0.0, 'all_done' => true];
        }

        $itemIds = $template->items()->pluck('id');
        $total   = $itemIds->count();

        if ($total === 0) {
            return ['total' => 0, 'completed' => 0, 'percent' => 0.0, 'all_done' => true];
        }

        $completed = TeamChecklistCompletion::whereIn('checklist_item_id', $itemIds)
            ->where('team_id', $team->id)
            ->count();

        $percent = round(($completed / $total) * 100, 1);

        return [
            'total'     => $total,
            'completed' => $completed,
            'percent'   => $percent,
            'all_done'  => $completed >= $total,
        ];
    }

    public function toggleChecklist(ChecklistItem $item, Team $team, User $user): ?TeamChecklistCompletion
    {
        $existing = TeamChecklistCompletion::where('checklist_item_id', $item->id)
            ->where('team_id', $team->id)
            ->first();

        if ($existing) {
            $existing->delete();
            return null;
        }

        return TeamChecklistCompletion::create([
            'checklist_item_id' => $item->id,
            'team_id'           => $team->id,
            'completed_by_id'   => $user->id,
            'completed_at'      => now(),
        ]);
    }

    public function addFeedback(Milestone $milestone, Team $team, User $lecturer, string $content): MilestoneFeedback
    {
        return MilestoneFeedback::create([
            'milestone_id' => $milestone->id,
            'team_id'      => $team->id,
            'given_by_id'  => $lecturer->id,
            'content'      => $content,
            'status'       => FeedbackStatus::Open,
        ]);
    }

    public function acknowledgeFeedback(MilestoneFeedback $feedback, User $user): MilestoneFeedback
    {
        $isMember = $feedback->team->members()->where('user_id', $user->id)->exists();
        if (!$isMember) {
            throw new \DomainException('Hanya anggota tim yang dapat mengakui feedback ini.');
        }

        $feedback->update([
            'status'          => FeedbackStatus::Acknowledged,
            'acknowledged_at' => now(),
        ]);

        return $feedback->refresh();
    }

    public function resolveFeedback(MilestoneFeedback $feedback, User $user): MilestoneFeedback
    {
        $isGiver = $feedback->given_by_id === $user->id;
        $isStaff = $user->hasAnyRole(['program_coordinator', 'kaprodi', 'kajur']);

        if (!$isGiver && !$isStaff) {
            throw new \DomainException('Hanya pemberi feedback atau koordinator yang dapat menyelesaikan feedback ini.');
        }

        $feedback->update([
            'status'      => FeedbackStatus::Resolved,
            'resolved_at' => now(),
        ]);

        return $feedback->refresh();
    }
}
