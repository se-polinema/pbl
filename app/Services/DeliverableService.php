<?php

namespace App\Services;

use App\Models\Deliverable;
use App\Models\Milestone;
use App\Models\RevisionRequest;
use App\Models\Team;
use App\Models\User;

class DeliverableService
{
    public function submit(Team $team, Milestone $milestone, User $submitter, array $data, array $files = []): Deliverable
    {
        $deliverable = Deliverable::withTrashed()
            ->firstOrNew(['team_id' => $team->id, 'milestone_id' => $milestone->id]);

        if ($deliverable->exists && ! in_array($deliverable->status, ['draft', 'revision_requested'])) {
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
            'status'       => 'submitted',
            'submitted_at' => now(),
            'version'      => $newVersion,
        ]);

        $deliverable->save();

        $version = $deliverable->versions()->create([
            'version'         => $newVersion,
            'submitted_by_id' => $submitter->id,
            'notes'           => $data['notes'] ?? null,
            'status'          => 'submitted',
        ]);

        foreach ($files as $file) {
            $version->addMedia($file)->toMediaCollection('version_files');
        }

        return $deliverable->refresh();
    }

    public function requestRevision(Deliverable $deliverable, User $reviewer, string $reason): RevisionRequest
    {
        if (! in_array($deliverable->status, ['submitted', 'under_review'])) {
            throw new \DomainException('Cannot request revision: deliverable is not in submitted or under_review status.');
        }

        $deliverable->update(['status' => 'revision_requested']);

        $latest = $deliverable->latestVersion;
        if ($latest) {
            $latest->update([
                'status'         => 'revision_requested',
                'reviewer_id'    => $reviewer->id,
                'reviewer_notes' => $reason,
                'reviewed_at'    => now(),
            ]);
        }

        return RevisionRequest::create([
            'deliverable_id'   => $deliverable->id,
            'requested_by_id'  => $reviewer->id,
            'reason'           => $reason,
            'status'           => 'open',
        ]);
    }

    public function accept(Deliverable $deliverable, User $reviewer): Deliverable
    {
        if (! in_array($deliverable->status, ['submitted', 'under_review'])) {
            throw new \DomainException('Cannot accept deliverable: it is not in submitted or under_review status.');
        }

        $deliverable->update([
            'status'      => 'accepted',
            'accepted_at' => now(),
        ]);

        $latest = $deliverable->latestVersion;
        if ($latest) {
            $latest->update([
                'status'      => 'accepted',
                'reviewer_id' => $reviewer->id,
                'reviewed_at' => now(),
            ]);
        }

        RevisionRequest::where('deliverable_id', $deliverable->id)
            ->where('status', 'open')
            ->update(['status' => 'closed']);

        return $deliverable->refresh();
    }

    public function reject(Deliverable $deliverable, User $reviewer, string $reason): Deliverable
    {
        $deliverable->update(['status' => 'rejected']);

        $latest = $deliverable->latestVersion;
        if ($latest) {
            $latest->update([
                'status'         => 'rejected',
                'reviewer_id'    => $reviewer->id,
                'reviewer_notes' => $reason,
                'reviewed_at'    => now(),
            ]);
        }

        return $deliverable->refresh();
    }
}
