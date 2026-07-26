<?php

namespace App\Services;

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
                'type'             => $data['type'] ?? 'internal',
                'sharing_mode'     => $data['sharing_mode'] ?? 'exclusive',
                'max_team_size'    => $data['max_team_size'] ?? 5,
                'max_teams'        => $data['max_teams'] ?? 1,
                'proposed_by_id'   => $proposer->id,
                'proposed_by_role' => $proposerRole,
                'status'           => 'proposed',
            ]);

            // Mirror the block's bundled subjects onto the project
            foreach ($block->blockCourses as $bc) {
                $project->projectCourses()->create([
                    'course_id'    => $bc->course_id,
                    'grade_weight' => $bc->grade_weight,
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
                'status'             => 'submitted',
                'submitted_at'       => now(),
            ]);

            return $proposal;
        });
    }

    public function review(ProjectProposal $proposal, User $reviewer, string $status, ?string $notes = null): ProjectProposal
    {
        return DB::transaction(function () use ($proposal, $reviewer, $status, $notes) {
            $proposal->update([
                'status'         => $status,
                'reviewer_id'    => $reviewer->id,
                'reviewed_at'    => now(),
                'reviewer_notes' => $notes,
            ]);

            if ($status === 'approved') {
                $proposal->project->update(['status' => 'approved']);
            } elseif ($status === 'rejected') {
                $proposal->project->update(['status' => 'rejected']);
            }

            return $proposal->fresh();
        });
    }

    public function approve(ProjectProposal $proposal, User $reviewer, ?string $notes = null): ProjectProposal
    {
        return $this->review($proposal, $reviewer, 'approved', $notes);
    }
}
