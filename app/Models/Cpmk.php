<?php

namespace App\Models;

use App\Support\UuidPivot;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cpmk extends Model
{
    use HasUuids, HasFactory, SoftDeletes;

    protected $fillable = ['course_id', 'code', 'description', 'sort_order'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function cpls(): BelongsToMany
    {
        return $this->belongsToMany(Cpl::class, 'cpmk_cpl')->using(UuidPivot::class);
    }

    public function attainments(): HasMany
    {
        return $this->hasMany(CpmkAttainment::class);
    }
}
