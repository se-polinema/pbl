<?php

namespace App\Services;

use App\Enums\DeliverableStatus;
use App\Enums\DeliverableVersionStatus;
use App\Enums\RevisionRequestStatus;
use App\Models\Deliverable;
use App\Models\Milestone;
use App\Models\RevisionRequest;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeliverableService
{
    public function submit(Team $team, Milestone $milestone, User $submitter, array $data, array $files = []): Deliverable
    {
        return DB::transaction(function () use ($team, $milestone, $submitter, $data, $files) {
            // The team row also serialises first submissions, when there is no deliverable row to lock yet.
            Team::whereKey($team->id)->lockForUpdate()->first();

            $deliverable = Deliverable::withTrashed()
                ->lockForUpdate()
                ->firstOrNew(['team_id' => $team->id, 'milestone_id' => $milestone->id]);

            if ($deliverable->exists && ! in_array($deliverable->status, [DeliverableStatus::Draft, DeliverableStatus::RevisionRequested])) {
                throw new \DomainException('Deliverable already submitted and cannot be resubmitted in its current status.');
            }

            $newVersion = $deliverable->exists ? $deliverable->version + 1 : 1;

            if (! $deliverable->exists) {
                $deliverable->fill([
                    'team_id'     => $team->id,
                    'milestone_id' => $milestone->id,
                ]);
            }

            $deliverable->fill([
                'title'        => $data['title'] ?? $deliverable->title ?? 'Deliverable',
                'description'  => $data['description'] ?? $deliverable->description,
                'status'       => DeliverableStatus::Submitted,
                'submitted_at' => now(),
                'version'      => $newVersion,
            ]);

            $deliverable->save();

            $version = $deliverable->versions()->create([
                'version'         => $newVersion,
                'submitted_by_id' => $submitter->id,
                'notes'           => $data['notes'] ?? null,
                'status'          => DeliverableVersionStatus::Submitted,
            ]);

            foreach ($files as $file) {
                $version->addMedia($file)->toMediaCollection('version_files');
            }

            return $deliverable->refresh();
        });
    }

    public function requestRevision(Deliverable $deliverable, User $reviewer, string $reason): RevisionRequest
    {
        if (! in_array($deliverable->status, [DeliverableStatus::Submitted, DeliverableStatus::UnderReview])) {
            throw new \DomainException('Cannot request revision: deliverable is not in submitted or under_review status.');
        }

        $deliverable->update(['status' => DeliverableStatus::RevisionRequested]);

        $latest = $deliverable->latestVersion;
        if ($latest) {
            $latest->update([
                'status'         => DeliverableVersionStatus::RevisionRequested,
                'reviewer_id'    => $reviewer->id,
                'reviewer_notes' => $reason,
                'reviewed_at'    => now(),
            ]);
        }

        return RevisionRequest::create([
            'deliverable_id'   => $deliverable->id,
            'requested_by_id'  => $reviewer->id,
            'reason'           => $reason,
            'status'           => RevisionRequestStatus::Open,
        ]);
    }

    public function accept(Deliverable $deliverable, User $reviewer): Deliverable
    {
        if (! in_array($deliverable->status, [DeliverableStatus::Submitted, DeliverableStatus::UnderReview])) {
            throw new \DomainException('Cannot accept deliverable: it is not in submitted or under_review status.');
        }

        $deliverable->update([
            'status'      => DeliverableStatus::Accepted,
            'accepted_at' => now(),
        ]);

        $latest = $deliverable->latestVersion;
        if ($latest) {
            $latest->update([
                'status'      => DeliverableVersionStatus::Accepted,
                'reviewer_id' => $reviewer->id,
                'reviewed_at' => now(),
            ]);
        }

        RevisionRequest::where('deliverable_id', $deliverable->id)
            ->where('status', RevisionRequestStatus::Open)
            ->update(['status' => RevisionRequestStatus::Closed]);

        return $deliverable->refresh();
    }

    public function reject(Deliverable $deliverable, User $reviewer, string $reason): Deliverable
    {
        $deliverable->update(['status' => DeliverableStatus::Rejected]);

        $latest = $deliverable->latestVersion;
        if ($latest) {
            $latest->update([
                'status'         => DeliverableVersionStatus::Rejected,
                'reviewer_id'    => $reviewer->id,
                'reviewer_notes' => $reason,
                'reviewed_at'    => now(),
            ]);
        }

        return $deliverable->refresh();
    }
}
