<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A member taken out of a team by leave; their work stays with the team. */
class FormerTeamMember extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = ['team_id', 'user_id', 'joined_at', 'left_at'];

    protected $casts = ['joined_at' => 'datetime', 'left_at' => 'datetime'];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
