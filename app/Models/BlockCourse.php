<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockCourse extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = ['pbl_block_id', 'course_id', 'grade_weight'];

    protected $casts = ['grade_weight' => 'decimal:2'];

    public function pblBlock(): BelongsTo
    {
        return $this->belongsTo(PblBlock::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
