<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeachingEvaluation extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'pbl_block_id', 'user_id', 'lecturer_id',
        'responses', 'score', 'submitted_at',
    ];

    protected $casts = [
        'responses'    => 'array',
        'submitted_at' => 'datetime',
    ];

    public function pblBlock() { return $this->belongsTo(PblBlock::class); }
    public function user()     { return $this->belongsTo(User::class); }
    public function lecturer() { return $this->belongsTo(User::class, 'lecturer_id'); }
}
