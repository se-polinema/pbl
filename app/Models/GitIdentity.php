<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\GitHost;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GitIdentity extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = ['user_id', 'provider', 'username', 'email'];

    protected $casts = [
        'provider' => GitHost::class,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
