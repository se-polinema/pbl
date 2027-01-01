<?php

namespace App\Models;

use App\Support\UuidPivot;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\TeamJoinMode;
use App\Enums\TeamRole;
use App\Enums\TeamStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Team extends Model
{
    use HasUuids, HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'pbl_block_id', 'class_group_id', 'project_id', 'name', 'slug', 'code',
        'status', 'max_members', 'join_mode',
    ];

    protected $casts = [
        'status'    => TeamStatus::class,
        'join_mode' => TeamJoinMode::class,
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable();
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(PblBlock::class, 'pbl_block_id');
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    /** Members taken out for leave; their work stays with the team. */
    public function formerMembers(): HasMany
    {
        return $this->hasMany(FormerTeamMember::class);
    }

    public function activeMembers(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function leader(): HasOne
    {
        return $this->hasOne(TeamMember::class)->where('role', TeamRole::Leader);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_members')->using(UuidPivot::class)
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function isFull(): bool
    {
        return $this->members()->count() >= $this->max_members;
    }

    /** Milestones of the team's block; lets {team}/{milestone} bindings be scoped. */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class, 'pbl_block_id', 'pbl_block_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function gates(): HasMany
    {
        return $this->hasMany(MilestoneGate::class);
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(MilestoneFeedback::class);
    }

    public function deliverables(): HasMany
    {
        return $this->hasMany(Deliverable::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function cpmkAttainments(): HasMany
    {
        return $this->hasMany(CpmkAttainment::class);
    }

    public function cplAttainments(): HasMany
    {
        return $this->hasMany(CplAttainment::class);
    }

    public function repositories(): HasMany
    {
        return $this->hasMany(Repository::class);
    }

    public function logbooks(): HasMany
    {
        return $this->hasMany(Logbook::class);
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    public function peerAssessments(): HasMany
    {
        return $this->hasMany(PeerAssessment::class);
    }

    public function selfAssessments(): HasMany
    {
        return $this->hasMany(SelfAssessment::class);
    }

    public function reflections(): HasMany
    {
        return $this->hasMany(Reflection::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }

    public function defenses(): HasMany
    {
        return $this->hasMany(Defense::class);
    }

    public function expoFeedbacks(): HasMany
    {
        return $this->hasMany(ExpoFeedback::class);
    }

    public function originalityChecks(): HasMany
    {
        return $this->hasMany(OriginalityCheck::class);
    }

    // ── Query scopes ─────────────────────────────────────────────────────────

    /**
     * Filter teams to those whose block belongs to a specific academic term.
     */
    public function scopeForTerm($query, string $termId): void
    {
        $query->whereHas('block', fn ($b) => $b->where('academic_term_id', $termId));
    }
}
