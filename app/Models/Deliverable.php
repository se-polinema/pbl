<?php

namespace App\Models;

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
    use HasFactory, SoftDeletes, InteractsWithMedia;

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
        return $this->hasOne(DeliverableVersion::class)->ofMany('version', 'max');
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
