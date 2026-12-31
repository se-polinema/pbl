<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * For a pivot table with its own id: attach() writes through the query builder,
 * which cannot fill a UUID, so every such relation says using(UuidPivot::class).
 */
class UuidPivot extends Pivot
{
    use HasUuids;
}
