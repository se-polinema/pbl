<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectShowcase extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'project_id', 'tagline', 'story', 'cover_image_url',
        'view_count', 'clap_count', 'published_at', 'featured_at', 'feature_order',
    ];

    protected $casts = [
        'story'        => 'array',
        'published_at' => 'datetime',
        'featured_at'  => 'datetime',
    ];

    public function project() { return $this->belongsTo(Project::class); }
}
