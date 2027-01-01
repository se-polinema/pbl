<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\GateStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MilestoneGate extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'milestone_id', 'team_id', 'status', 'approved_by_id', 'approved_at', 'notes',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'status'      => GateStatus::class,
    ];

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }
}
