<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\DegreeLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudyProgram extends Model
{
    use HasUuids, HasFactory, SoftDeletes;

    protected $fillable = ['department_id', 'code', 'name', 'short_name', 'level', 'vision', 'mission'];

    protected $casts = [
        'level' => DegreeLevel::class,
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function cpls(): HasMany
    {
        return $this->hasMany(Cpl::class);
    }
}
