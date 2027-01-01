<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\RevisionRequestStatus;
use App\Enums\DeliverableStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Deliverable extends Model implements HasMedia
{
    use HasUuids, HasFactory, SoftDeletes, InteractsWithMedia;

    protected $fillable = [
        'team_id', 'milestone_id', 'title', 'description',
        'status', 'submitted_at', 'accepted_at', 'version',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'accepted_at'  => 'datetime',
        'status'       => DeliverableStatus::class,
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('deliverable_files')->useDisk('deliverables');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DeliverableVersion::class)->orderBy('version');
    }

    public function latestVersion(): HasOne
    {
        // Not ofMany(): it takes MAX(id), which PostgreSQL has not for uuid.
        return $this->hasOne(DeliverableVersion::class)->orderByDesc('version');
    }

    public function revisionRequests(): HasMany
    {
        return $this->hasMany(RevisionRequest::class)->where('status', RevisionRequestStatus::Open);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }
}
