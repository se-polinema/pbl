<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\GitHost;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Repository extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = ['team_id', 'provider', 'url', 'default_branch', 'token'];

    protected $hidden = ['token'];

    protected $casts = [
        'provider' => GitHost::class,
        'token'    => 'encrypted',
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
