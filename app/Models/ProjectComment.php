<?php

namespace App\Models;

use App\Enums\CommentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectComment extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'user_id', 'visitor_name', 'body', 'status', 'moderated_at',
    ];

    protected $casts = [
        'moderated_at' => 'datetime',
        'status'       => CommentStatus::class,
    ];

    public function project() { return $this->belongsTo(Project::class); }
    public function user()    { return $this->belongsTo(User::class); }

    // ── Query scopes ─────────────────────────────────────────────────────────

    /**
     * Filter comments to those on projects belonging to a specific academic term.
     */
    public function scopeForTerm($query, int $termId): void
    {
        $query->whereHas('project.pblBlock', fn ($b) => $b->where('academic_term_id', $termId));
    }
}
