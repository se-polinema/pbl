<?php

namespace App\Models;

use App\Support\UuidPivot;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\BlockStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PblBlock extends Model
{
    use HasUuids, HasFactory, SoftDeletes;

    protected $fillable = [
        'study_program_id', 'academic_term_id', 'schedule_template_id', 'coordinator_id',
        'name', 'description', 'status', 'max_teams_per_project', 'logbook_settings',
    ];

    protected $casts = [
        'status' => BlockStatus::class,
        'logbook_settings' => 'array',
    ];

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function scheduleTemplate(): BelongsTo
    {
        return $this->belongsTo(ScheduleTemplate::class);
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    public function blockCourses(): HasMany
    {
        return $this->hasMany(BlockCourse::class);
    }

    public function blockLecturers(): HasMany
    {
        return $this->hasMany(BlockLecturer::class);
    }

    public function calendarExceptions(): HasMany
    {
        return $this->hasMany(BlockCalendarException::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('sort_order');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class, 'pbl_block_id');
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'block_courses')->using(UuidPivot::class);
    }

    public function rubrics(): HasMany
    {
        return $this->hasMany(Rubric::class, 'pbl_block_id');
    }

    public function teachingEvaluations(): HasMany
    {
        return $this->hasMany(TeachingEvaluation::class);
    }

    public function obeReport()
    {
        return $this->hasOne(ObeReport::class);
    }

    // ── Query scopes ─────────────────────────────────────────────────────────

    /**
     * Filter blocks to those belonging to a specific academic term.
     * Usage: PblBlock::forTerm($termId) or ->when($id, fn($q)=>$q->forTerm($id))
     */
    public function scopeForTerm($query, string $termId): void
    {
        $query->where('academic_term_id', $termId);
    }
}
