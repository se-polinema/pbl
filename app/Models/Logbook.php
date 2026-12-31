<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\LogbookStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Logbook extends Model
{
    use HasUuids, HasFactory, SoftDeletes;

    protected $fillable = [
        'team_id', 'user_id', 'milestone_id', 'week', 'activity', 'hours',
        'status', 'submitted_at', 'locked_at', 'verified_at', 'verified_by_id', 'rejection_reason',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'locked_at'    => 'datetime',
        'verified_at'  => 'datetime',
        'hours'        => 'decimal:1',
        'status'       => LogbookStatus::class,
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

    public function evidences(): HasMany
    {
        return $this->hasMany(LogbookEvidence::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_id');
    }
}
