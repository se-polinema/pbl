<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\ProjectSharingMode;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\ProjectVisibility;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Project extends Model
{
    use HasUuids, HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'pbl_block_id', 'title', 'slug', 'description', 'type', 'sharing_mode',
        'max_team_size', 'max_teams', 'proposed_by_id', 'proposed_by_role',
        'mentor_id', 'status', 'visibility', 'published_at', 'feature_order', 'metadata',
    ];

    protected $casts = [
        'metadata'     => 'array',
        'published_at' => 'datetime',
        'type'         => ProjectType::class,
        'sharing_mode' => ProjectSharingMode::class,
        'status'       => ProjectStatus::class,
        'visibility'   => ProjectVisibility::class,
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable();
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (Project $project) {
            if (empty($project->slug)) {
                $project->slug = Str::slug($project->title) . '-' . Str::random(6);
            }
        });
    }

    public function pblBlock(): BelongsTo
    {
        return $this->belongsTo(PblBlock::class);
    }

    public function proposedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by_id');
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_id');
    }

    public function projectCourses(): HasMany
    {
        return $this->hasMany(ProjectCourse::class);
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(ProjectProposal::class);
    }

    public function latestProposal(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        // Not latestOfMany(): it takes MAX(id), which PostgreSQL has not for uuid.
        return $this->hasOne(ProjectProposal::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function showcase()  { return $this->hasOne(ProjectShowcase::class); }
    public function claps()     { return $this->hasMany(ProjectClap::class); }
    public function comments()  { return $this->hasMany(ProjectComment::class); }
    public function follows()   { return $this->hasMany(ProjectFollow::class); }

    public function isPublic(): bool   { return in_array($this->visibility, [ProjectVisibility::Public, ProjectVisibility::Featured]); }
    public function isFeatured(): bool { return $this->visibility === ProjectVisibility::Featured; }

    // ── Query scopes ─────────────────────────────────────────────────────────

    /**
     * Filter projects to those belonging to blocks in a specific academic term.
     */
    public function scopeForTerm($query, string $termId): void
    {
        $query->whereHas('pblBlock', fn ($b) => $b->where('academic_term_id', $termId));
    }
}
