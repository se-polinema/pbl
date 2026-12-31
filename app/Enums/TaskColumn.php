<?php

namespace App\Enums;

/** Values of tasks.column. */
enum TaskColumn: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Done = 'done';
}
