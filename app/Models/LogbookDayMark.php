<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Casts\DateOnly;
use App\Enums\NoActivityReason;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogbookDayMark extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['logbook_id', 'mark_date', 'reason', 'note', 'is_late', 'late_days'];

    protected $casts = ['mark_date' => DateOnly::class, 'reason' => NoActivityReason::class, 'is_late' => 'boolean'];

    public function logbook(): BelongsTo
    {
        return $this->belongsTo(Logbook::class);
    }
}
