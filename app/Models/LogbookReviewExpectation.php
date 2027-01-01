<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\ReviewState;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogbookReviewExpectation extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['logbook_id', 'lecturer_id', 'due_at', 'state', 'reviewed_at'];

    protected $casts = ['due_at' => 'datetime', 'reviewed_at' => 'datetime', 'state' => ReviewState::class];

    public function logbook(): BelongsTo
    {
        return $this->belongsTo(Logbook::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }
}
