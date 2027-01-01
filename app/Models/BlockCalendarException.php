<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockCalendarException extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['pbl_block_id', 'date_from', 'date_to', 'label', 'created_by_id'];

    protected $casts = ['date_from' => DateOnly::class, 'date_to' => DateOnly::class];

    public function block(): BelongsTo
    {
        return $this->belongsTo(PblBlock::class, 'pbl_block_id');
    }
}
