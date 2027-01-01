<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectClap extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = ['project_id', 'ip_hash', 'clap_count', 'last_clapped_at'];

    protected $casts = ['last_clapped_at' => 'datetime'];

    public function project() { return $this->belongsTo(Project::class); }
}
