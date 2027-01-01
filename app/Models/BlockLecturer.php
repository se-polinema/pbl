<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BlockLecturer extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = ['pbl_block_id', 'user_id', 'course_id', 'is_coordinator'];

    protected $casts = ['is_coordinator' => 'boolean'];

    public function pblBlock(): BelongsTo
    {
        return $this->belongsTo(PblBlock::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** The classes this lecturer reviews; none means all classes of the block. */
    public function classGroups(): BelongsToMany
    {
        return $this->belongsToMany(ClassGroup::class, 'block_lecturer_class_groups');
    }
}
