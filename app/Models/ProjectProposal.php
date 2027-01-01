<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Enums\ProposalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectProposal extends Model
{
    use HasUuids, HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id', 'proposer_id', 'proposer_role', 'title', 'description',
        'problem_statement', 'expected_outcome', 'industry_partner',
        'mentor_name', 'mentor_contact', 'status', 'reviewer_id',
        'reviewed_at', 'reviewer_notes', 'submitted_at', 'metadata',
    ];

    /** Holds the revision history; pages receive it only for those it concerns. */
    protected $hidden = ['metadata'];

    protected $casts = [
        'reviewed_at'  => 'datetime',
        'submitted_at' => 'datetime',
        'metadata'     => 'array',
        'status'       => ProposalStatus::class,
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposer_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
