<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\LogbookStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * The weekly logbook of one student in one team (PRD-14). `status` is a cache of
 * the derivation rule, written by LogbookService only.
 */
class Logbook extends Model
{
    use HasUuids, HasFactory, SoftDeletes;

    protected $fillable = [
        'team_id', 'user_id', 'milestone_id', 'week_start', 'version', 'status', 'submitted_at', 'locked_at',
        'is_late', 'late_days', 'reopened_at', 'reopened_by_id', 'reopen_reason', 'verified_by_one',
    ];

    protected $casts = [
        'week_start'      => DateOnly::class,
        'version'         => 'integer',
        'submitted_at'    => 'datetime',
        'locked_at'       => 'datetime',
        'reopened_at'     => 'datetime',
        'is_late'         => 'boolean',
        'late_days'       => 'integer',
        'verified_by_one' => 'boolean',
        'status'          => LogbookStatus::class,
    ];

    protected $attributes = ['version' => 1, 'status' => LogbookStatus::Draft->value, 'is_late' => false, 'late_days' => 0, 'verified_by_one' => false];

    /** Those of a member who was taken out of the team for leave and is not back (PRD-17). */
    public function scopeOfFormerMember(Builder $query): void
    {
        $query->whereExists(fn ($former) => $former->from('former_team_members')
            ->whereColumn('former_team_members.team_id', 'logbooks.team_id')
            ->whereColumn('former_team_members.user_id', 'logbooks.user_id')
            ->whereNotExists(fn ($member) => $member->from('team_members')
                ->whereColumn('team_members.team_id', 'logbooks.team_id')
                ->whereColumn('team_members.user_id', 'logbooks.user_id')));
    }

    /** Submitted, and no lecturer has reviewed the current version yet. */
    public function scopeAwaitingFirstReview(Builder $query): void
    {
        $query->where('logbooks.status', LogbookStatus::Submitted)
            ->whereNotExists(fn ($review) => $review->from('logbook_reviews')
                ->whereColumn('logbook_reviews.logbook_id', 'logbooks.id')
                ->whereColumn('logbook_reviews.version', 'logbooks.version'));
    }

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

    public function activities(): HasMany
    {
        return $this->hasMany(LogbookActivity::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(LogbookDayMark::class);
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(LogbookEvidence::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(LogbookReview::class);
    }

    public function expectations(): HasMany
    {
        return $this->hasMany(LogbookReviewExpectation::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(LogbookSubmission::class);
    }
}
