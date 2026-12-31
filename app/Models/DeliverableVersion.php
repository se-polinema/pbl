<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\DeliverableVersionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class DeliverableVersion extends Model implements HasMedia
{
    use HasUuids, HasFactory, InteractsWithMedia;

    protected $fillable = [
        'deliverable_id', 'version', 'submitted_by_id', 'notes',
        'status', 'reviewer_id', 'reviewer_notes', 'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'status'      => DeliverableVersionStatus::class,
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('version_files')->useDisk('deliverables');
    }

    public function deliverable(): BelongsTo
    {
        return $this->belongsTo(Deliverable::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
