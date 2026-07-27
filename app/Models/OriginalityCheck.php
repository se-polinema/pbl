<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OriginalityCheck extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id', 'deliverable_id', 'provider', 'status',
        'score', 'report_url', 'metadata', 'checked_at',
    ];

    protected $casts = [
        'metadata'   => 'array',
        'checked_at' => 'datetime',
    ];

    public function team() { return $this->belongsTo(Team::class); }
    public function deliverable() { return $this->belongsTo(Deliverable::class); }
}
