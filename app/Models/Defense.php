<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\DefenseStatus;
use App\Enums\DefenseVerdict;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Defense extends Model
{
    use HasUuids, HasFactory, SoftDeletes;

    protected $fillable = [
        'team_id', 'milestone_id', 'scheduled_at', 'location',
        'duration_minutes', 'panel_user_ids', 'status', 'verdict',
        'verdict_notes', 'concluded_at',
    ];

    protected $casts = [
        'panel_user_ids' => 'array',
        'scheduled_at'   => 'datetime',
        'concluded_at'   => 'datetime',
        'status'         => DefenseStatus::class,
        'verdict'        => DefenseVerdict::class,
    ];

    public function team() { return $this->belongsTo(Team::class); }
    public function milestone() { return $this->belongsTo(Milestone::class); }
    public function scores() { return $this->hasMany(DefenseScore::class); }

    public function panelists()
    {
        return User::whereIn('id', $this->panel_user_ids ?? [])->get();
    }

    public function averageScore(): float
    {
        return $this->scores()->avg('total_score') ?? 0.0;
    }
}
