<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\MilestoneStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Milestone extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'pbl_block_id', 'template_milestone_id', 'label', 'due_date',
        'week_offset', 'sort_order', 'is_gate', 'is_proposal', 'is_defense',
        'weight', 'status', 'approval_required',
    ];

    protected $casts = [
        'due_date'          => 'date',
        'is_gate'           => 'boolean',
        'is_proposal'       => 'boolean',
        'is_defense'        => 'boolean',
        'approval_required' => 'boolean',
        'weight'            => 'decimal:2',
        'status'            => MilestoneStatus::class,
    ];

    public function pblBlock(): BelongsTo
    {
        return $this->belongsTo(PblBlock::class);
    }

    public function templateMilestone(): BelongsTo
    {
        return $this->belongsTo(TemplateMilestone::class);
    }

    public function gate(): HasOne
    {
        return $this->hasOne(MilestoneGate::class);
    }

    public function template(): HasOne
    {
        return $this->hasOne(DeliverableTemplate::class);
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(MilestoneFeedback::class);
    }

    public function gates(): HasMany
    {
        return $this->hasMany(MilestoneGate::class);
    }

    public function deliverables(): HasMany
    {
        return $this->hasMany(Deliverable::class);
    }
}
