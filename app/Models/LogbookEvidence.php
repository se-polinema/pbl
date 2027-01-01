<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\EvidenceType;
use App\Enums\EvidenceVerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogbookEvidence extends Model
{
    use HasUuids, HasFactory;

    protected $table = 'logbook_evidences';

    protected $fillable = [
        'logbook_id', 'logbook_activity_id', 'type', 'ref', 'media_uuid', 'provider', 'commit_hash',
        'author_email', 'committed_at', 'verification_status', 'checks', 'verified_by_id', 'verified_at',
    ];

    protected $casts = [
        'committed_at'        => 'datetime',
        'verified_at'         => 'datetime',
        'checks'              => 'array',
        'type'                => EvidenceType::class,
        'verification_status' => EvidenceVerificationStatus::class,
    ];

    public function logbook(): BelongsTo
    {
        return $this->belongsTo(Logbook::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(LogbookActivity::class, 'logbook_activity_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_id');
    }
}
