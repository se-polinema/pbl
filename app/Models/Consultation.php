<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\ConsultationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Consultation extends Model
{
    use HasUuids, HasFactory, SoftDeletes;

    protected $fillable = [
        'team_id', 'milestone_id', 'lecturer_id', 'scheduled_at', 'held_at',
        'duration_minutes', 'topic', 'notes', 'action_items', 'status', 'requested_by_id',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'held_at'      => 'datetime',
        'action_items' => 'array',
        'status'       => ConsultationStatus::class,
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }
}
