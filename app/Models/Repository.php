<?php

namespace App\Models;

use App\Enums\GitHost;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Repository extends Model
{
    use HasFactory;

    protected $fillable = ['team_id', 'provider', 'url', 'default_branch', 'token_encrypted'];

    protected $casts = [
        'provider' => GitHost::class,
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function commits(): HasMany
    {
        return $this->hasMany(Commit::class);
    }
}
