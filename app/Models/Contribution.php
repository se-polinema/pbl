<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\ContributionScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contribution extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'team_id', 'user_id', 'milestone_id', 'scope',
        'logbook_hours', 'verified_commits', 'tasks_completed',
        'peer_score', 'self_score', 'contribution_factor', 'computed_at',
    ];

    protected $casts = [
        'logbook_hours'       => 'decimal:2',
        'peer_score'          => 'decimal:2',
        'self_score'          => 'decimal:2',
        'contribution_factor' => 'decimal:4',
        'computed_at'         => 'datetime',
        'scope'               => ContributionScope::class,
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }
}
