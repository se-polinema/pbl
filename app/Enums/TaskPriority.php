<?php

namespace App\Enums;

/** Values of tasks.priority. */
enum TaskPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
}
