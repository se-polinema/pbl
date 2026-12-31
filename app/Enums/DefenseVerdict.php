<?php

namespace App\Enums;

/** Values of defenses.verdict. */
enum DefenseVerdict: string
{
    case Pass = 'pass';
    case Revise = 'revise';
    case Fail = 'fail';
}
