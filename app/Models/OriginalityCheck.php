<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\OriginalityStatus;
use App\Support\SafeUrl;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OriginalityCheck extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'team_id', 'deliverable_id', 'provider', 'status',
        'score', 'report_url', 'metadata', 'checked_at',
    ];

    protected $casts = [
        'metadata'   => 'array',
        'checked_at' => 'datetime',
        'status'     => OriginalityStatus::class,
    ];

    public function team() { return $this->belongsTo(Team::class); }
    public function deliverable() { return $this->belongsTo(Deliverable::class); }

    /** HARD-16: the link comes from an outside service; anything but https is dropped. */
    protected function reportUrl(): Attribute
    {
        return Attribute::set(fn (?string $url) => SafeUrl::isHttps($url) ? $url : null);
    }
}
