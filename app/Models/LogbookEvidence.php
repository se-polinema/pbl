<?php

namespace App\Models;

use App\Enums\EvidenceType;
use App\Enums\EvidenceVerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogbookEvidence extends Model
{
    use HasFactory;

    protected $table = 'logbook_evidences';

    protected $fillable = [
        'logbook_id', 'type', 'ref', 'media_id', 'provider', 'commit_hash',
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

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_id');
    }
}
