<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Milestone extends Model
{
    protected $fillable = [
        'pbl_block_id', 'template_milestone_id', 'label', 'due_date',
        'week_offset', 'sort_order', 'is_gate', 'is_proposal', 'is_defense',
        'weight', 'status', 'approval_required',
    ];

    protected $casts = [
        'due_date'        => 'date',
        'is_gate'         => 'boolean',
        'is_proposal'     => 'boolean',
        'is_defense'      => 'boolean',
        'approval_required' => 'boolean',
        'weight'          => 'decimal:2',
    ];

    public function pblBlock(): BelongsTo
    {
        return $this->belongsTo(PblBlock::class);
    }

    public function templateMilestone(): BelongsTo
    {
        return $this->belongsTo(TemplateMilestone::class);
    }
}
