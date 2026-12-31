<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Guards ids that arrive outside route binding and validation. PostgreSQL raises
 * an error when a uuid column is compared with anything else.
 */
final class Uuid
{
    public static function orNull(mixed $value): ?string
    {
        return is_string($value) && Str::isUuid($value) ? $value : null;
    }

    /** For ids in a URL: none at all stays none, a malformed one is a 404. */
    public static function orFail(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return self::orNull($value) ?? abort(404);
    }
}
