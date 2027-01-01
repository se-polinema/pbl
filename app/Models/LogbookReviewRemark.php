<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogbookReviewRemark extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['logbook_review_id', 'logbook_activity_id', 'remark'];

    public function review(): BelongsTo
    {
        return $this->belongsTo(LogbookReview::class, 'logbook_review_id');
    }
}
