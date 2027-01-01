<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\ObeReportStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ObeReport extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'pbl_block_id', 'generated_by_id',
        'cpmk_summary', 'cpl_summary', 'eval_summary',
        'improvement_actions', 'status', 'finalized_at',
    ];

    protected $casts = [
        'cpmk_summary' => 'array',
        'cpl_summary'  => 'array',
        'eval_summary' => 'array',
        'finalized_at' => 'datetime',
        'status'       => ObeReportStatus::class,
    ];

    public function pblBlock()    { return $this->belongsTo(PblBlock::class); }
    public function generatedBy() { return $this->belongsTo(User::class, 'generated_by_id'); }
}
