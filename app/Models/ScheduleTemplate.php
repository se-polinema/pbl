<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleTemplate extends Model
{
    use HasUuids, HasFactory;
    protected $fillable = ['name', 'description', 'total_weeks', 'is_default'];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function milestones(): HasMany
    {
        return $this->hasMany(TemplateMilestone::class)->orderBy('sort_order');
    }
}
