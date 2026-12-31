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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProposalService
{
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
        return DB::transaction(function () use ($proposal, $reviewer, $status, $notes) {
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
    }

    public function approve(ProjectProposal $proposal, User $reviewer, ?string $notes = null): ProjectProposal
    {
        return $this->review($proposal, $reviewer, ProposalStatus::Approved, $notes);
    }
}
