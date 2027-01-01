<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogbookActivity extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['logbook_id', 'activity_date', 'description', 'hours', 'task_id', 'is_late', 'late_days'];

    protected $casts = ['activity_date' => DateOnly::class, 'hours' => 'decimal:1', 'is_late' => 'boolean'];

    public function logbook(): BelongsTo
    {
        return $this->belongsTo(Logbook::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(LogbookEvidence::class);
    }
}
