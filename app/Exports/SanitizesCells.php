<?php

namespace App\Exports;

use Illuminate\Support\Collection;

/**
 * HARD-15: text that a spreadsheet would read as a formula gets an apostrophe in
 * front. Numbers are left alone, and so is the "-" that stands for "no value".
 */
trait SanitizesCells
{
    private function safeCell(mixed $value): mixed
    {
        return is_string($value) && $value !== '-' && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function safeRows(Collection $rows): Collection
    {
        return $rows->map(fn (array $row) => array_map($this->safeCell(...), $row));
    }
}
