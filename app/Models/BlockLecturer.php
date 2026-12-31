<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
