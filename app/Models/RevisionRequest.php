<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\RevisionRequestStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevisionRequest extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'deliverable_id', 'requested_by_id', 'reason', 'status', 'addressed_at',
    ];

    protected $casts = [
        'addressed_at' => 'datetime',
        'status'       => RevisionRequestStatus::class,
    ];

    public function deliverable(): BelongsTo
    {
        return $this->belongsTo(Deliverable::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }
}
