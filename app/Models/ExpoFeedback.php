<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\ExpoFeedbackType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpoFeedback extends Model
{
    use HasUuids, HasFactory;

    protected $table = 'expo_feedbacks';

    protected $fillable = [
        'team_id', 'user_id', 'visitor_name', 'organization', 'type',
        'rating', 'comment', 'responses', 'submitted_at', 'entered_by_id',
    ];

    protected $casts = [
        'responses'    => 'array',
        'submitted_at' => 'datetime',
        'type'         => ExpoFeedbackType::class,
    ];

    public function team() { return $this->belongsTo(Team::class); }
    public function user() { return $this->belongsTo(User::class); }
}
