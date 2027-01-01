<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\ReviewDecision;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogbookReview extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['logbook_id', 'reviewer_id', 'version', 'decision', 'comment', 'resolved_at', 'resolved_by_id', 'resolve_reason'];

    protected $casts = ['decision' => ReviewDecision::class, 'resolved_at' => 'datetime', 'version' => 'integer'];

    public function logbook(): BelongsTo
    {
        return $this->belongsTo(Logbook::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id')->withTrashed();
    }

    public function remarks(): HasMany
    {
        return $this->hasMany(LogbookReviewRemark::class);
    }

    /** A revision request its author or a coordinator has not closed yet. */
    public function isOpenRequest(): bool
    {
        return $this->decision === ReviewDecision::RequestRevision && $this->resolved_at === null;
    }
}
