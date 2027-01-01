<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogbookSubmission extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['logbook_id', 'version', 'submitted_at', 'is_late', 'snapshot'];

    protected $casts = ['submitted_at' => 'datetime', 'is_late' => 'boolean', 'snapshot' => 'array', 'version' => 'integer'];

    public function logbook(): BelongsTo
    {
        return $this->belongsTo(Logbook::class);
    }
}
