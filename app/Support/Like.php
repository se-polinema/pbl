<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/** HARD-21: case-insensitive "contains" in which `%` and `_` are ordinary characters. */
class Like
{
    /** $column is a name from the code, never from input. */
    public static function contains(Builder $query, string $column, string $value): Builder
    {
        // SQLite has no default escape character, so one is named explicitly.
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($value));

        return $query->whereRaw(
            'lower('.$query->getQuery()->getGrammar()->wrap($column).") like ? escape '!'",
            ['%'.$escaped.'%'],
        );
    }
}
