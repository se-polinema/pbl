<?php

namespace App\Support\Access;

use Illuminate\Support\Facades\Gate;

/** Builds the `can` props of a page from the same policies the actions use (AUTH-7). */
class Abilities
{
    /**
     * @param array<string, array{0: string, 1: mixed}> $checks flag => [ability, gate arguments]
     * @return array<string, bool>
     */
    public static function of(array $checks): array
    {
        return array_map(fn (array $check) => Gate::allows($check[0], $check[1]), $checks);
    }
}
