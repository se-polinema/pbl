<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** A class such as "3B-TI"; `class` is reserved in PHP. */
class ClassGroup extends Model
{
    use HasUuids, HasFactory;

    public const NAME_LENGTH = 20;

    protected $fillable = ['study_program_id', 'academic_term_id', 'name'];

    /** Case and spacing never make two classes (PRD-16 CLS-5). */
    public static function normalizeName(string $name): string
    {
        return Str::upper(preg_replace('/\s+/u', '', $name));
    }

    protected function name(): Attribute
    {
        return Attribute::set(fn (string $value) => self::normalizeName($value));
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    /** Whether it is a class of the block's study program and term. */
    public function fits(PblBlock $block): bool
    {
        return $this->study_program_id === $block->study_program_id
            && $this->academic_term_id === $block->academic_term_id;
    }

    /** The classes a block can enroll. */
    public function scopeForBlock($query, PblBlock $block): void
    {
        $query->where('study_program_id', $block->study_program_id)
            ->where('academic_term_id', $block->academic_term_id);
    }

    public function blockLecturers(): BelongsToMany
    {
        return $this->belongsToMany(BlockLecturer::class, 'block_lecturer_class_groups');
    }

    /** Whether enrollments or teams, removed ones included, or a lecturer's assignment refer to it. */
    public function isInUse(): bool
    {
        return $this->enrollments()->withTrashed()->exists() || $this->teams()->withTrashed()->exists()
            || $this->blockLecturers()->exists();
    }
}
