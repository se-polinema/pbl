<?php

namespace App\Notifications;

use App\Enums\ProposalStatus;
use App\Models\ProjectProposal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ProposalDecided extends Notification
{
    use Queueable;

    public function __construct(public readonly ProjectProposal $proposal) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return NotificationTypes::aliasFor(self::class);
    }

    public function toArray(object $notifiable): array
    {
        $revise = $this->proposal->status === ProposalStatus::RevisionRequested;
        $outcome = match ($this->proposal->status) {
            ProposalStatus::Approved => 'Proposal approved',
            ProposalStatus::Rejected => 'Proposal rejected',
            ProposalStatus::RevisionRequested => 'Revision requested on your proposal',
            default => 'Proposal updated',
        };

        return [
            'message'    => "{$outcome}: {$this->proposal->title}",
            'project_id' => $this->proposal->project_id,
            'href'       => route($revise ? 'projects.revise' : 'projects.show', $this->proposal->project_id, false),
            'type'       => NotificationTypes::aliasFor(self::class),
        ];
    }
}
