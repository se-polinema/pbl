<?php

namespace App\Enums;

/** Values of student_term_statuses.status. A student without a row is active. */
enum StudentStatus: string
{
    case Active = 'active';
    case OnLeave = 'on_leave';
    case Left = 'left';
    case Graduated = 'graduated';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
