<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DefenseScore extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'defense_id', 'panelist_id', 'scores', 'total_score', 'notes', 'scored_at',
    ];

    protected $casts = [
        'scores'    => 'array',
        'scored_at' => 'datetime',
    ];

    public function defense() { return $this->belongsTo(Defense::class); }
    public function panelist() { return $this->belongsTo(User::class, 'panelist_id'); }
}
