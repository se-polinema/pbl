<?php

namespace Database\Seeders\Demo;

use RuntimeException;

/** Demo seeders create accounts with a shared password, so they never run outside development. */
trait GuardsEnvironment
{
    protected function guardEnvironment(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(static::class.' may only run in the local or testing environment.');
        }
    }
}
