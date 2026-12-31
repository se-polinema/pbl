<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemplateMilestone extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'schedule_template_id', 'label', 'week_offset', 'sort_order',
        'is_gate', 'is_proposal', 'is_defense', 'weight',
    ];

    protected $casts = [
        'is_gate'     => 'boolean',
        'is_proposal' => 'boolean',
        'is_defense'  => 'boolean',
        'weight'      => 'decimal:2',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(ScheduleTemplate::class, 'schedule_template_id');
    }
}
