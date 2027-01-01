<?php

namespace App\Services;

use App\Enums\ProjectSharingMode;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\ProposalStatus;
use App\Models\PblBlock;
use App\Models\Project;
use App\Models\ProjectProposal;
use App\Models\User;
use App\Notifications\ProposalDecided;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProposalService
{
    private const AWAITING_DECISION = [ProposalStatus::Submitted, ProposalStatus::UnderReview];

    public function propose(PblBlock $block, User $proposer, array $data): ProjectProposal
    {
        return DB::transaction(function () use ($block, $proposer, $data) {
            $proposerRole = $proposer->hasRole('student') ? 'student' : 'lecturer';

            $project = Project::create([
                'pbl_block_id'     => $block->id,
                'title'            => $data['title'],
                'slug'             => Str::slug($data['title']) . '-' . Str::random(6),
                'description'      => $data['description'] ?? null,
                'type'             => $data['type'] ?? ProjectType::Internal,
                'sharing_mode'     => $data['sharing_mode'] ?? ProjectSharingMode::Exclusive,
                'max_team_size'    => $data['max_team_size'] ?? 5,
                'max_teams'        => $data['max_teams'] ?? 1,
                'proposed_by_id'   => $proposer->id,
                'proposed_by_role' => $proposerRole,
                'status'           => ProjectStatus::Proposed,
            ]);

            // Mirror the block's bundled subjects onto the project
            foreach ($block->blockCourses as $blockCourse) {
                $project->projectCourses()->create([
                    'course_id'    => $blockCourse->course_id,
                    'grade_weight' => $blockCourse->grade_weight,
                ]);
            }

            $proposal = ProjectProposal::create([
                'project_id'         => $project->id,
                'proposer_id'        => $proposer->id,
                'proposer_role'      => $proposerRole,
                'title'              => $data['title'],
                'description'        => $data['description'] ?? '',
                'problem_statement'  => $data['problem_statement'] ?? null,
                'expected_outcome'   => $data['expected_outcome'] ?? null,
                'industry_partner'   => $data['industry_partner'] ?? null,
                'mentor_name'        => $data['mentor_name'] ?? null,
                'mentor_contact'     => $data['mentor_contact'] ?? null,
                'status'             => ProposalStatus::Submitted,
                'submitted_at'       => now(),
            ]);

            return $proposal;
        });
    }

    public function review(ProjectProposal $proposal, User $reviewer, ProposalStatus $status, ?string $notes = null): ProjectProposal
    {
        $reviewed = DB::transaction(function () use ($proposal, $reviewer, $status, $notes) {
            // Locked, so that two decisions at once cannot both apply.
            $proposal = ProjectProposal::whereKey($proposal->id)->lockForUpdate()->firstOrFail();

            if (! in_array($proposal->status, self::AWAITING_DECISION, true)) {
                throw new \DomainException('This proposal is not waiting for a decision.');
            }

            $proposal->update([
                'status'         => $status,
                'reviewer_id'    => $reviewer->id,
                'reviewed_at'    => now(),
                'reviewer_notes' => $notes,
            ]);

            if ($status === ProposalStatus::Approved) {
                $proposal->project->update(['status' => ProjectStatus::Approved]);
            } elseif ($status === ProposalStatus::Rejected) {
                $proposal->project->update(['status' => ProjectStatus::Rejected]);
            }

            return $proposal->fresh();
        });

        $reviewed->proposer?->notify(new ProposalDecided($reviewed));

        return $reviewed;
    }

    /**
     * The proposer's edit of a proposal sent back for revision submits it again.
     * What was asked for moves to the proposal's history (D73).
     */
    public function resubmit(ProjectProposal $proposal, array $data): ProjectProposal
    {
        return DB::transaction(function () use ($proposal, $data) {
            $proposal = ProjectProposal::whereKey($proposal->id)->lockForUpdate()->firstOrFail();

            if ($proposal->status !== ProposalStatus::RevisionRequested) {
                throw new \DomainException('This proposal is not waiting for a revision.');
            }

            $metadata = $proposal->metadata ?? [];
            $metadata['revisions'][] = [
                'notes'        => $proposal->reviewer_notes,
                'reviewer_id'  => $proposal->reviewer_id,
                'requested_at' => $proposal->reviewed_at?->toIso8601String(),
            ];

            $proposal->update([
                'title'             => $data['title'],
                'description'       => $data['description'] ?? '',
                'problem_statement' => $data['problem_statement'] ?? null,
                'expected_outcome'  => $data['expected_outcome'] ?? null,
                'industry_partner'  => $data['industry_partner'] ?? null,
                'mentor_name'       => $data['mentor_name'] ?? null,
                'mentor_contact'    => $data['mentor_contact'] ?? null,
                'status'            => ProposalStatus::Submitted,
                'submitted_at'      => now(),
                'reviewer_id'       => null,
                'reviewed_at'       => null,
                'reviewer_notes'    => null,
                'metadata'          => $metadata,
            ]);

            $proposal->project->update([
                'title'         => $data['title'],
                'description'   => $data['description'] ?? null,
                'type'          => $data['type'],
                'sharing_mode'  => $data['sharing_mode'],
                'max_team_size' => $data['max_team_size'],
                'max_teams'     => $data['max_teams'] ?? 1,
            ]);

            return $proposal;
        });
    }

    public function approve(ProjectProposal $proposal, User $reviewer, ?string $notes = null): ProjectProposal
    {
        return $this->review($proposal, $reviewer, ProposalStatus::Approved, $notes);
    }
}
